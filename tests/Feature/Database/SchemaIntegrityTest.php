<?php

namespace Tests\Feature\Database;

use App\Models\Experience;
use App\Models\Guest;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Audit automatique du schéma : chaque nouvelle table ou colonne est contrôlée sans écrire de test dédié.
 * Toute colonne ajoutée sans clé étrangère, sans contrainte de valeurs ou sans unicité fait échouer ce test.
 */
class SchemaIntegrityTest extends TestCase
{
    use RefreshDatabase;

    /** Tables techniques de Laravel / paquets, hors périmètre métier. */
    private const FRAMEWORK = ['sessions', 'jobs', 'job_batches', 'failed_jobs', 'cache', 'cache_locks', 'password_reset_tokens', 'media', 'migrations'];

    private function columns(): array
    {
        return DB::select('SELECT table_name AS t, column_name AS c, data_type AS d, column_type AS ct, is_nullable AS n
            FROM information_schema.columns WHERE table_schema = DATABASE()');
    }

    private function business(): array
    {
        return array_values(array_filter($this->columns(), fn ($r) => ! in_array($r->t, self::FRAMEWORK, true)));
    }

    private function checks(): string
    {
        return mb_strtolower(implode("\n", array_map(fn ($r) => $r->table_name.'|'.$r->check_clause,
            DB::select('SELECT table_name, check_clause FROM information_schema.check_constraints WHERE constraint_schema = DATABASE()'))));
    }

    public function test_every_id_column_is_a_real_foreign_key(): void
    {
        $fks = collect(DB::select('SELECT table_name AS t, column_name AS c FROM information_schema.key_column_usage
            WHERE table_schema = DATABASE() AND referenced_table_name IS NOT NULL'))->map(fn ($r) => "$r->t.$r->c")->all();
        // order_id : identifiant envoyé à la banque ; subject_id : lien polymorphe du journal (avec subject_type)
        $allowed = ['payments.order_id', 'activity_log.subject_id'];
        foreach ($this->business() as $r) {
            if ((str_ends_with($r->c, '_id') || in_array($r->c, ['created_by', 'issued_by'], true)) && ! in_array("$r->t.$r->c", $allowed, true)) {
                $this->assertContains("$r->t.$r->c", $fks, "$r->t.$r->c n'a pas de clé étrangère");
            }
        }
    }

    public function test_money_is_stored_as_unsigned_integer_cents_never_as_float(): void
    {
        foreach ($this->business() as $r) {
            $this->assertNotContains($r->d, ['float', 'double', 'decimal'], "$r->t.$r->c : pas de nombre à virgule en base");
            if (str_ends_with($r->c, '_cents')) {
                $this->assertContains($r->d, ['int', 'bigint'], "$r->t.$r->c doit être un entier");
                $this->assertStringContainsString('unsigned', $r->ct, "$r->t.$r->c doit être positif");
                if (! in_array($r->t, ['menus', 'menu_items'], true)) { // prix facultatif sur la carte (« inclus »)
                    $this->assertSame('NO', $r->n, "$r->t.$r->c ne doit pas être vide");
                }
            }
        }
    }

    public function test_every_status_like_column_is_limited_by_a_check_constraint(): void
    {
        $checks = $this->checks();
        foreach ($this->business() as $r) {
            if (in_array($r->c, ['status', 'source', 'role', 'meal_type', 'price_unit', 'travel_mode', 'last_status', 'to_status', 'from_status', 'currency'], true)) {
                $this->assertMatchesRegularExpression('/^'.preg_quote($r->t, '/').'\|.*`?'.preg_quote($r->c, '/').'`?\s*(in|=)/m', $checks, "$r->t.$r->c accepte n'importe quelle valeur");
            }
        }
    }

    public function test_references_tokens_and_keys_are_unique(): void
    {
        $unique = collect(DB::select('SELECT table_name AS t, column_name AS c FROM information_schema.statistics
            WHERE table_schema = DATABASE() AND non_unique = 0 AND seq_in_index = 1'))->map(fn ($r) => "$r->t.$r->c")->all();
        foreach ($this->business() as $r) {
            if (in_array($r->c, ['reference', 'public_token', 'idempotency_key', 'slug', 'number', 'ical_token', 'export_token', 'provider_ref', 'order_id', 'email'], true) && $r->t !== 'guests') {
                $this->assertContains("$r->t.$r->c", $unique, "$r->t.$r->c devrait être unique");
            }
        }
    }

    public function test_dates_ranges_are_ordered_by_the_database(): void
    {
        $checks = $this->checks();
        foreach (['bookings' => '`check_out` > `check_in`', 'room_rates' => '`ends_on` > `starts_on`', 'room_blocks' => '`ends_on` > `starts_on`'] as $t => $rule) {
            $this->assertStringContainsString($t.'|', $checks);
            $this->assertStringContainsString($rule, $checks, "$t : la fin doit être après le début");
        }
    }

    public function test_deleting_history_never_cascades_from_people_or_rooms(): void
    {
        $rules = collect(DB::select('SELECT k.table_name AS t, k.column_name AS c, r.delete_rule AS d FROM information_schema.key_column_usage k
            JOIN information_schema.referential_constraints r ON r.constraint_schema = k.constraint_schema AND r.constraint_name = k.constraint_name
            WHERE k.table_schema = DATABASE()'))->mapWithKeys(fn ($r) => ["$r->t.$r->c" => $r->d]);
        // supprimer un client, une chambre, une unité ou une réservation facturée ne doit jamais effacer l'historique
        foreach (['bookings.guest_id', 'experience_bookings.guest_id', 'booking_rooms.room_unit_id', 'room_nights.room_unit_id', 'room_units.room_id', 'invoices.booking_id', 'payments.booking_id', 'room_nights.booking_room_id'] as $fk) {
            $this->assertSame('RESTRICT', $rules[$fk] ?? null, "$fk doit bloquer la suppression");
        }
    }

    public function test_new_constraints_reject_inconsistent_rows(): void
    {
        $x = Experience::factory()->create(['price_cents' => 1000, 'price_unit' => 'per_person']);
        $g = Guest::factory()->create();
        $row = fn (array $o) => array_merge(['reference' => 'X'.random_int(10000, 99999), 'experience_id' => $x->id, 'guest_id' => $g->id, 'date' => '2027-05-10',
            'people' => 2, 'label' => 'Test', 'unit_price_cents' => 1000, 'price_unit' => 'per_person', 'total_cents' => 2000, 'currency' => 'MAD',
            'status' => 'pending', 'public_token' => bin2hex(random_bytes(16)), 'idempotency_key' => (string) Str::uuid()], $o);
        DB::table('experience_bookings')->insert($row([])); // cohérent : accepté
        foreach ([['total_cents' => 1000], ['price_unit' => 'per_hour'], ['currency' => 'EUR'], ['price_unit' => 'per_group', 'total_cents' => 2000]] as $bad) {
            try {
                DB::transaction(fn () => DB::table('experience_bookings')->insert($row($bad)));
                $this->fail('Ligne incohérente acceptée : '.json_encode($bad));
            } catch (QueryException) {
                $this->addToAssertionCount(1);
            }
        }
        $token = DB::table('experience_bookings')->value('public_token');
        $this->expectException(QueryException::class);
        DB::table('experience_bookings')->insert($row(['public_token' => $token]));
    }
}
