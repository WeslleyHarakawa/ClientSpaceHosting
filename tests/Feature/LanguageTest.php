<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_language_has_a_translation_file_and_renders_the_login(): void
    {
        foreach (array_keys(config('clientspace.locales')) as $code) {
            if ($code !== 'en') {
                $this->assertFileExists(lang_path("$code.json"));
                $this->assertIsArray(json_decode(file_get_contents(lang_path("$code.json")), true), $code);
            }
            $this->get("/login?lang=$code")->assertOk();
        }
    }

    public function test_the_browser_language_is_used_and_the_choice_is_remembered(): void
    {
        $this->get('/login', ['Accept-Language' => 'pt-BR,pt;q=0.9'])->assertSee('Bem-vindo de volta');
        $this->get('/login?lang=de')->assertSee('Willkommen zurück')->assertCookie('lang', 'de');
        $this->get('/login?lang=br')->assertSee('Bem-vindo de volta')->assertSee('lang=br', false)->assertDontSee('lang=pt_BR', false)->assertCookie('lang', 'pt_BR');
        $this->get('/login?lang=pt_BR')->assertSee('Bem-vindo de volta');
        $this->get('/login?lang=xx', ['Accept-Language' => 'en'])->assertSee('Welcome Back');
    }

    public function test_the_country_of_the_visitor_comes_before_the_browser_but_after_a_choice(): void
    {
        $title = ['pt_BR' => 'Bem-vindo de volta', 'de' => 'Willkommen zurück', 'en' => 'Welcome Back'];
        $this->get('/login', ['CF-IPCountry' => 'BR', 'Accept-Language' => 'en'])->assertSee($title['pt_BR'])->assertSee('<span>BR</span>', false);
        $this->get('/login', ['CF-IPCountry' => 'CH', 'Accept-Language' => 'en,fr;q=0.8'])->assertSee('lang="fr"', false);
        $this->get('/login', ['CF-IPCountry' => 'CH', 'Accept-Language' => 'en'])->assertSee($title['de']);
        // none of our languages is spoken there, or the country is not known: the browser decides
        $this->get('/login', ['CF-IPCountry' => 'JP', 'Accept-Language' => 'de'])->assertSee($title['de']);
        $this->get('/login', ['CF-IPCountry' => 'XX', 'Accept-Language' => 'de'])->assertSee($title['de']);
        \App\Models\Setting::set('default_language', 'en');
        $this->get('/login', ['CF-IPCountry' => 'BR'])->assertSee($title['en']);
        \App\Models\Setting::set('default_language', '');
        $this->withCookie('lang', 'de')->get('/login', ['CF-IPCountry' => 'BR'])->assertSee($title['de']);
    }

    public function test_every_page_is_dark_until_the_visitor_picks_light(): void
    {
        foreach (['/', '/login'] as $page) {
            $this->get($page)->assertOk()->assertSee("t==='light'?t:'dark'", false);
        }
        $this->get('/no-such-page')->assertNotFound()->assertSee('data-theme="dark"', false)->assertSee('404');
    }
}
