<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pages')) {
            return;
        }

        foreach (Page::officialDefaults() as $slug => $defaults) {
            $page = Page::where('slug', $slug)->first();

            if (! $page) {
                foreach (Page::slugAliases() as $alias => $target) {
                    if ($target === $slug) {
                        $aliasPage = Page::where('slug', $alias)->first();
                        if ($aliasPage) {
                            $aliasPage->update([
                                'slug' => $slug,
                                'is_active' => true,
                            ]);
                            $page = $aliasPage;
                            break;
                        }
                    }
                }
            }

            if ($page) {
                $updates = ['is_active' => true];
                if (trim(strip_tags((string) $page->content)) === '') {
                    $updates['content'] = $defaults['content'];
                }
                $page->update($updates);
            } else {
                Page::create([
                    'title' => $defaults['title'],
                    'slug' => $slug,
                    'content' => $defaults['content'],
                    'is_active' => true,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Yasal zorunlu sayfalar geri alınmaz.
    }
};
