<?php

namespace App\Console\Commands;

use App\Models\Post;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

#[Signature('app:generate-sitemap')]
#[Description('Generate sitemap.xml with homepage, pricing, and published blog posts')]
class GenerateSitemap extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $sitemap = Sitemap::create()
            ->add(
                Url::create('https://nexabot.click/')
                    ->setPriority(1.0)
            )
            ->add(
                Url::create('https://nexabot.click/pricing/basic')
                    ->setPriority(0.9)
            )
            ->add(
                Url::create('https://nexabot.click/pricing/pro')
                    ->setPriority(0.9)
            )
            ->add(
                Url::create('https://nexabot.click/pricing/business')
                    ->setPriority(0.9)
            )
            ->add(
                Url::create('https://nexabot.click/pricing/smart-admission')
                    ->setPriority(0.9)
            )
            ->add(
                Url::create('https://nexabot.click/blog')
                    ->setPriority(0.8)
            );

        Post::published()->get()->each(function (Post $post) use ($sitemap) {
            $sitemap->add(
                Url::create("https://nexabot.click/blog/{$post->slug}")
                    ->setPriority(0.7)
            );
        });

        $sitemap->writeToFile(public_path('sitemap.xml'));

        $this->info('Sitemap berhasil dibuat!');
    }
}
