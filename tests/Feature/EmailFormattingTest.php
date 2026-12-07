<?php

namespace Tests\Feature;

use App\Mail\SendEmailWithAttachment;
use App\Models\User;
use App\Models\Vaga;
use App\Models\Curriculo;
use App\Jobs\SendUserEmailJob;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailFormattingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_email_view_has_correct_formatting_and_attachments(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'name' => 'Felipe Silva',
            'application_text' => 'Olá, tenho interesse na vaga.',
            'linkedin_link' => 'https://linkedin.com/in/felipe',
            'github_link' => 'https://github.com/felipe',
        ]);

        $curriculo = Curriculo::factory()->create([
            'user_id' => $user->id,
            'language' => 'pt_br',
            'external_url' => 'https://meu-cv.com/pdf',
        ]);

        $vaga = Vaga::factory()->create([
            'user_id' => $user->id,
            'cargo' => 'Desenvolvedor Laravel',
            'empresa' => 'Empresa X',
            'language' => 'pt_br',
        ]);

        $mailData = [
            'empresa' => $vaga->empresa,
            'email' => $vaga->email,
            'recrutador' => $vaga->recrutador,
            'cargo' => $vaga->cargo,
            'language' => $vaga->language,
            'relocation' => $vaga->relocation,
            'relocation_city' => $vaga->relocation_city,
            'nome' => $user->name,
            'linkedin' => $user->linkedin_link,
            'github' => $user->github_link,
            'user_email' => $user->email,
            'application_text' => $user->application_text,
            'cover_letter' => $user->cover_letter,
            'curriculo_url' => $curriculo->external_url,
            'is_fallback_english' => false,
        ];

        $mailable = new SendEmailWithAttachment($mailData);

        // Assert the PDF attachments are included
        $this->assertCount(2, $mailable->attachments());
        $mailable->assertHasAttachment(Attachment::fromPath(public_path('carta-apresentacao-psd.pdf')));
        $mailable->assertHasAttachment(Attachment::fromPath(public_path('felipe-ap-silva.pdf')));

        // Render the view to check content
        $body = view('email.application', ['data' => $mailData])->render();

        $this->assertStringContainsString('Olá, tenho interesse na vaga.', $body);
        $this->assertStringContainsString('Currículo', $body);
        $this->assertStringContainsString('https://meu-cv.com/pdf', $body);
        $this->assertStringContainsString('LinkedIn', $body);
        $this->assertStringContainsString('https://linkedin.com/in/felipe', $body);
        $this->assertStringContainsString('GitHub', $body);
        $this->assertStringContainsString('https://github.com/felipe', $body);
        $this->assertStringNotContainsString('Empresa X', $body); // Should not be in the body anymore
        $this->assertStringNotContainsString('<html', $body); // Plain text only
    }

    public function test_email_view_has_correct_formatting_with_only_user_data(): void
    {
        $mailData = [
            'empresa' => 'Tech Corp',
            'email' => 'hr@tech.com',
            'recrutador' => 'John Doe',
            'cargo' => 'Laravel Developer',
            'language' => 'us',
            'relocation' => false,
            'relocation_city' => null,
            'nome' => 'Felipe Silva',
            'linkedin' => 'https://linkedin.com/in/felipe',
            'github' => 'https://github.com/felipe',
            'user_email' => 'felipe@test.com',
            'application_text' => 'Hello, I am interested.',
            'cover_letter' => null,
            'curriculo_url' => 'https://meu-cv.com/en',
            'is_fallback_english' => false,
        ];

        $body = view('email.application', ['data' => $mailData])->render();

        $this->assertStringContainsString('Hello, I am interested.', $body);
        $this->assertStringContainsString('Currículo', $body); // Text is now fixed to "Currículo"
        $this->assertStringContainsString('LinkedIn', $body);
        $this->assertStringContainsString('GitHub', $body);
        $this->assertStringNotContainsString('Tech Corp', $body);
        $this->assertStringNotContainsString('John Doe', $body);
    }

    public function test_email_view_replaces_company_placeholder(): void
    {
        $mailData = [
            'empresa' => 'Apple Inc',
            'email' => 'hr@apple.com',
            'recrutador' => 'Tim Cook',
            'cargo' => 'iOS Developer',
            'language' => 'pt_br',
            'relocation' => false,
            'relocation_city' => null,
            'nome' => 'Felipe Silva',
            'linkedin' => 'https://linkedin.com/in/felipe',
            'github' => 'https://github.com/felipe',
            'user_email' => 'felipe@test.com',
            'application_text' => 'Olá, gostaria de trabalhar na [NOME_EMPRESA].',
            'cover_letter' => 'Prezados da [NOME_EMPRESA], segue meu CV.',
            'curriculo_url' => 'https://meu-cv.com/pt',
            'is_fallback_english' => false,
        ];

        $mailable = new SendEmailWithAttachment($mailData);
        $content = $mailable->content();
        $body = $content->with['body'];

        $this->assertStringContainsString('Olá, gostaria de trabalhar na Apple Inc.', $body);
        $this->assertStringContainsString('Prezados da Apple Inc, segue meu CV.', $body);
        $this->assertStringNotContainsString('[NOME_EMPRESA]', $body);
    }
}
