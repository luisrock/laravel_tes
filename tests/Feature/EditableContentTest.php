<?php

use App\Models\EditableContent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Testes do fluxo de EditableContent — páginas públicas e edição admin.
 *
 * NOTA: A rota pública GET /{slug} só aceita o slug 'precedentes-vinculantes-cpc'
 * devido ao constraint ->where('slug', 'precedentes-vinculantes-cpc') no web.php.
 * A edição admin usa rotas separadas com middleware admin_access.
 */

// ==========================================
// Página Pública
// ==========================================

describe('Página Pública de Conteúdo', function () {

    it('exibe conteúdo publicado com slug válido', function () {
        EditableContent::create([
            'slug' => 'precedentes-vinculantes-cpc',
            'title' => 'Precedentes Vinculantes no CPC',
            'content' => '<p>Conteúdo sobre precedentes vinculantes</p>',
            'published' => true,
        ]);

        $this->get('/precedentes-vinculantes-cpc')
            ->assertStatus(200)
            ->assertSee('Precedentes Vinculantes no CPC');
    });

    it('retorna 404 para slug inexistente', function () {
        $this->get('/slug-que-nao-existe-xyz')
            ->assertNotFound();
    });

    it('retorna 404 para conteúdo não publicado', function () {
        EditableContent::create([
            'slug' => 'precedentes-vinculantes-cpc',
            'title' => 'Rascunho',
            'content' => '<p>Conteúdo não publicado</p>',
            'published' => false,
        ]);

        $this->get('/precedentes-vinculantes-cpc')
            ->assertNotFound();
    });

});

// ==========================================
// Edição Admin
// ==========================================

describe('Edição de Conteúdo (Admin)', function () {

    it('permite edição para admin com role admin', function () {
        $admin = createAdminUser();

        DB::table('editable_contents')->insert([
            'slug' => 'pagina-teste',
            'title' => 'Página de Teste',
            'content' => '<p>Conteúdo</p>',
            'published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin/content/pagina-teste/edit')
            ->assertStatus(200);
    });

    it('retorna 403 para usuário comum na edição', function () {
        $user = User::factory()->create();

        DB::table('editable_contents')->insert([
            'slug' => 'pagina-teste-403',
            'title' => 'Página',
            'content' => '<p>Conteúdo</p>',
            'published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get('/admin/content/pagina-teste-403/edit')
            ->assertForbidden();
    });

    it('valida campos obrigatórios no update', function () {
        $admin = createAdminUser();

        DB::table('editable_contents')->insert([
            'slug' => 'pagina-validacao',
            'title' => 'Título Original',
            'content' => '<p>Conteúdo original</p>',
            'published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->put('/admin/content/pagina-validacao', [
                'title' => '',
                'content' => '',
            ])
            ->assertSessionHasErrors(['title', 'content']);
    });

    it('atualiza conteúdo com sucesso e redireciona', function () {
        $admin = createAdminUser();

        DB::table('editable_contents')->insert([
            'slug' => 'precedentes-vinculantes-cpc',
            'title' => 'Título Original',
            'content' => '<p>Conteúdo original</p>',
            'published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->put('/admin/content/precedentes-vinculantes-cpc', [
                'title' => 'Título Atualizado',
                'content' => '<p>Novo conteúdo</p>',
                'published' => true,
            ])
            ->assertRedirect(route('content.show', 'precedentes-vinculantes-cpc'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('editable_contents', [
            'slug' => 'precedentes-vinculantes-cpc',
            'title' => 'Título Atualizado',
        ]);
    });

    it('redireciona para homepage ao atualizar conteúdo precedentes-home', function () {
        $admin = createAdminUser();

        DB::table('editable_contents')->insert([
            'slug' => 'precedentes-home',
            'title' => 'Conteúdo Home',
            'content' => '<p>Texto da home</p>',
            'published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->put('/admin/content/precedentes-home', [
                'title' => 'Conteúdo Home Atualizado',
                'content' => '<p>Novo texto da home</p>',
            ])
            ->assertRedirect(route('searchpage'));
    });

});

// ==========================================
// Conteúdo atualizado com o regime da relevância (art. 927, III-A)
// ==========================================

describe('Atualização dos textos de precedentes (relevância)', function () {

    beforeEach(function () {
        foreach (['precedentes-home', 'precedentes-vinculantes-cpc'] as $slug) {
            EditableContent::create([
                'slug' => $slug,
                'title' => 'Texto antigo',
                'content' => '<p>Os 5 tipos de precedentes</p>',
                'published' => true,
            ]);
        }

        $this->migration = require database_path('migrations/2026_12_08_105136_update_precedentes_editable_contents_relevancia.php');
    });

    it('atualiza o guia com o inciso III-A e os temas de relevância', function () {
        $this->migration->up();

        $this->get('/precedentes-vinculantes-cpc')
            ->assertSuccessful()
            ->assertSee('Precedentes obrigatórios no CPC: guia do art. 927')
            ->assertSee('III-A')
            ->assertSee('Tema de relevância')
            ->assertSee('/sumula/stf/sv13', false)
            ->assertDontSee('Os 5 tipos de precedentes');
    });

    it('atualiza o bloco da home com os seis incisos do art. 927', function () {
        $this->migration->up();

        $home = EditableContent::where('slug', 'precedentes-home')->first();

        expect($home->title)->toBe('Precedentes obrigatórios no CPC (art. 927)')
            ->and($home->content)->toContain('Inciso III-A')
            ->and($home->content)->toContain('Temas de relevância')
            ->and($home->content)->not->toContain('col-lg-6');
    });

    it('restaura os textos anteriores no rollback', function () {
        $this->migration->up();
        $this->migration->down();

        $guia = EditableContent::where('slug', 'precedentes-vinculantes-cpc')->first();

        expect($guia->title)->toBe('Precedentes Vinculantes no Código de Processo Civil')
            ->and($guia->content)->toContain('O que são Precedentes Vinculantes?');
    });

});
