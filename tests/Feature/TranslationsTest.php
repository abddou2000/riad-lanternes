<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * L'admin est en français : aucune phrase de Filament ne doit rester une clé brute
 * (« filament::components/required-mark.label »), affichée ou lue par un lecteur d'écran.
 */
class TranslationsTest extends TestCase
{
    private const NAMESPACES = ['actions' => 'filament-actions', 'filament' => 'filament-panels', 'forms' => 'filament-forms', 'infolists' => 'filament-infolists',
        'notifications' => 'filament-notifications', 'schemas' => 'filament-schemas', 'support' => 'filament', 'tables' => 'filament-tables', 'widgets' => 'filament-widgets'];

    /** Fonctions de Filament non utilisées ici (double authentification, constructeur de requêtes). */
    private const UNUSED = ['auth/multi-factor/'];

    private function flat(array $a, string $p = ''): array
    {
        $o = [];
        foreach ($a as $k => $v) {
            $o += is_array($v) ? $this->flat($v, "$p$k.") : ["$p$k" => $v];
        }

        return $o;
    }

    public function test_every_filament_sentence_exists_in_french(): void
    {
        app()->setLocale('fr');
        $missing = [];
        foreach (self::NAMESPACES as $pkg => $ns) {
            $dir = base_path("vendor/filament/$pkg/resources/lang/en");
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
                $group = substr($file->getPathname(), strlen($dir) + 1, -4);
                if (array_filter(self::UNUSED, fn ($u) => str_starts_with($group, $u))) {
                    continue;
                }
                foreach (array_keys($this->flat(include $file->getPathname())) as $key) {
                    $full = "$ns::$group.$key";
                    if (__($full) === $full) {
                        $missing[] = $full;
                    }
                }
            }
        }
        $this->assertSame([], $missing);
    }
}
