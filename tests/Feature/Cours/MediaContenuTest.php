<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Stevebauman\Purify\Facades\Purify;

require_once __DIR__.'/helpers.php';

it('garde les vidéos YouTube et Vimeo intégrées et les fichiers vidéo', function () {
    $html = Purify::clean('<figure class="media-embed"><iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0" allowfullscreen="allowfullscreen"></iframe></figure>'
        .'<figure class="media-embed"><iframe src="https://player.vimeo.com/video/103456789"></iframe></figure>'
        .'<figure class="media-embed"><video src="/storage/cours/contenu/x/a.mp4" controls="controls"></video></figure>');

    expect($html)->toContain('youtube-nocookie.com/embed/dQw4w9WgXcQ')->toContain('allowfullscreen')
        ->toContain('player.vimeo.com/video/103456789')->toContain('<video')->toContain('class="media-embed"');
});

it('retire toute autre iframe et tout script du contenu', function () {
    $html = Purify::clean('<p>ok</p><iframe src="https://evil.example/x"></iframe><iframe src="https://www.youtube-nocookie.com.evil.example/embed/dQw4w9WgXcQ"></iframe>'
        .'<video src="javascript:alert(1)" onplay="alert(2)"></video><script>alert(3)</script>');

    expect($html)->toContain('ok')->not->toContain('evil.example')->not->toContain('javascript:')->not->toContain('onplay')->not->toContain('<script');
});

it('enregistre et liste les médias d’un cours pour son formateur seulement', function () {
    Storage::fake('public');
    $course = courseFixture();
    $teacher = userWithRole('super-admin');

    $this->actingAs($teacher)->postJson(route('formateur.courses.images', $course), ['file' => UploadedFile::fake()->create('Ma vidéo.mp4', 8000, 'video/mp4')])
        ->assertOk()->assertJsonPath('mime', 'video/mp4');
    $this->actingAs($teacher)->getJson(route('formateur.courses.media', $course))->assertOk()->assertJsonPath('0.name', 'ma-video.mp4');
    $this->actingAs($teacher)->postJson(route('formateur.courses.images', $course), ['file' => UploadedFile::fake()->create('virus.exe', 10)])->assertUnprocessable();
    $this->actingAs(userWithRole('instructor'))->getJson(route('formateur.courses.media', $course))->assertForbidden();
});
