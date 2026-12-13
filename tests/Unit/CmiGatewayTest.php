<?php

namespace Tests\Unit;

use App\Domain\Payments\CmiGateway;
use PHPUnit\Framework\TestCase;

/** Signature des retours bancaires CMI : toute modification doit être détectée. */
class CmiGatewayTest extends TestCase
{
    private function gw(string $key = 'STORE-KEY'): CmiGateway
    {
        return new CmiGateway('600000000', $key, 'https://testpayment.cmi.co.ma/fim/est3Dgate');
    }

    private function signed(): array
    {
        $p = ['clientid' => '600000000', 'oid' => 'PAY-1', 'amount' => '2340.00', 'currency' => '504', 'Response' => 'Approved', 'ProcReturnCode' => '00', 'rnd' => 'abc', 'encoding' => 'UTF-8'];
        $p['HASH'] = $this->gw()->hash($p);

        return $p;
    }

    public function test_untouched_callback_is_accepted(): void
    {
        $this->assertTrue($this->gw()->verify($this->signed()));
    }

    public function test_each_changed_field_is_detected(): void
    {
        foreach (['amount' => '1.00', 'oid' => 'PAY-2', 'Response' => 'Declined', 'ProcReturnCode' => '99', 'currency' => '978'] as $k => $v) {
            $p = $this->signed();
            $p[$k] = $v;
            $this->assertFalse($this->gw()->verify($p), "modification de $k non détectée");
        }
    }

    public function test_added_field_wrong_key_or_missing_hash_are_refused(): void
    {
        $p = $this->signed();
        $this->assertFalse($this->gw()->verify($p + ['extra' => '1']));
        $this->assertFalse($this->gw('OTHER-KEY')->verify($p));
        unset($p['HASH']);
        $this->assertFalse($this->gw()->verify($p));
        $this->assertFalse($this->gw()->verify(['HASH' => '']));
    }

    public function test_field_order_and_encoding_do_not_change_the_signature(): void
    {
        $p = $this->signed();
        $shuffled = array_reverse($p, true);
        $shuffled['encoding'] = 'ISO-8859-1';
        $this->assertTrue($this->gw()->verify($shuffled));
    }

    public function test_pipe_and_backslash_cannot_forge_a_signature(): void
    {
        $a = ['a' => 'x|y', 'b' => 'z'];
        $b = ['a' => 'x', 'b' => 'y|z'];
        $this->assertNotSame($this->gw()->hash($a), $this->gw()->hash($b));
    }

    public function test_configuration_requires_https_and_keys(): void
    {
        $this->assertTrue($this->gw()->isConfigured());
        $this->assertFalse((new CmiGateway('1', 'k', 'http://insecure'))->isConfigured());
        $this->assertFalse((new CmiGateway('', 'k', 'https://x'))->isConfigured());
    }
}
