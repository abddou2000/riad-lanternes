<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use Tests\TestCase;

/** Chaque valeur de chaque liste fermée a un libellé français affichable. */
class EnumsTest extends TestCase
{
    public function test_every_enum_case_has_a_label(): void
    {
        foreach (glob(__DIR__.'/../../app/Enums/*.php') as $file) {
            $enum = 'App\\Enums\\'.basename($file, '.php');
            if (! method_exists($enum, 'label')) {
                continue;
            }
            $labels = array_map(fn ($c) => $c->label(), $enum::cases());
            $this->assertNotContains('', $labels, $enum);
            $this->assertSame(count($labels), count(array_unique($labels)), "$enum : deux valeurs avec le même libellé");
        }
    }

    public function test_user_role_options_for_the_form(): void
    {
        $this->assertSame(['admin' => UserRole::Admin->label(), 'reception' => UserRole::Reception->label()], UserRole::options());
    }
}
