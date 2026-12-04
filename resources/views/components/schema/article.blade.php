@props([
    'article'
])

@php
    $breadcrumbs = \Diglactic\Breadcrumbs\Breadcrumbs::generate('article', $article);
    $breadcrumbItems = $breadcrumbs->map(fn ($item, $index): array => [
        '@type' => 'ListItem',
        'position' => $index + 1,
        'name' => $item->title,
        'item' => $item->url,
    ])->toArray();
@endphp

<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Article",
      "headline": {!! Js::encode($article->title) !!},
      "description": {!! Js::encode($article->excerpt(160)) !!},
      "image": {!! Js::encode($article->getFirstMediaUrl('media') ?: asset('/images/socialcard.png')) !!},
      "datePublished": {!! Js::encode($article->published_at?->toIso8601String()) !!},
      "dateModified": {!! Js::encode($article->updated_at->toIso8601String()) !!},
      "author": {
        "@type": "Person",
        "name": {!! Js::encode($article->user->name) !!},
        "url": {!! Js::encode(route('profile', $article->user->username)) !!}
      },
      "publisher": {
        "@type": "Organization",
        "name": "Laravel Cameroun",
        "logo": {
          "@type": "ImageObject",
          "url": {!! Js::encode(asset('/images/favicons/android-chrome-384x384.png')) !!}
        }
      },
      "mainEntityOfPage": {
        "@type": "WebPage",
        "@id": {!! Js::encode($article->canonicalUrl()) !!}
      },
      "wordCount": {{ str_word_count(strip_tags($article->body)) }},
      "articleBody": {!! Js::encode(Str::limit(strip_tags($article->body), 5000)) !!},
      "keywords": {!! Js::encode($article->tags->pluck('name')->implode(', ')) !!}
    },
    {
      "@type": "BreadcrumbList",
      "itemListElement": {!! Js::encode($breadcrumbItems, JSON_UNESCAPED_SLASHES) !!}
    }
  ]
}
</script>
