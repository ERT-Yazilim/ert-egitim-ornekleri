<?php

namespace Tests\Unit;

use App\Support\Domain;
use PHPUnit\Framework\TestCase;

class DomainTest extends TestCase
{
    public function test_ayni_site_ayni_alan_adina_donusur(): void
    {
        foreach (['ornek.com', 'https://www.ornek.com/', 'HTTP://Ornek.COM/blog?x=1', 'ornek.com.', 'www.ornek.com:8080'] as $input) {
            $this->assertSame('ornek.com', Domain::normalize($input), $input);
        }
    }

    public function test_turkce_alan_adi_punycode_olur(): void
    {
        $this->assertSame('xn--rnek-4qa.com', Domain::normalize('örnek.com'));
    }

    public function test_alt_alan_adi_korunur(): void
    {
        $this->assertSame('magaza.ornek.com', Domain::normalize('https://magaza.ornek.com'));
    }

    public function test_gecersiz_girdiler_null(): void
    {
        foreach (['', 'http://', 'ornek', 'ornek..com', '-ornek.com', 'ornek com'] as $input) {
            $this->assertNull(Domain::normalize($input), $input);
        }
    }
}
