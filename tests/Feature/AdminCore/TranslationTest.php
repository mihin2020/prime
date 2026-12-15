<?php

it('enregistre les traductions et les partage seulement en anglais', function () {
    $this->actingAs(userWithRole('super-admin'))
        ->put(route('admin.translations.update'), ['rows' => [['fr' => '  Nos   formations ', 'en' => 'Our courses'], ['fr' => 'Sans anglais', 'en' => '']]])
        ->assertRedirect()->assertSessionHasNoErrors();

    $this->withCookie('locale', 'en')->get(route('admin.translations.index'))
        ->assertInertia(fn ($page) => $page->component('Admin/Translations')->has('rows', 1)->where('translations', ['Nos formations' => 'Our courses']));
});

it('réserve l’écran des traductions à l’équipe', function () {
    $this->actingAs(userWithRole('student'))->get(route('admin.translations.index'))->assertForbidden();
});
