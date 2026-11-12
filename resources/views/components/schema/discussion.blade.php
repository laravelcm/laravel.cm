@props([
    'discussion'
])

@php
    $comments = $discussion->replies()
        ->with('user')
        ->latest()
        ->limit(10)
        ->get()
        ->map(fn ($reply): array => [
            '@type' => 'Comment',
            'text' => strip_tags($reply->body),
            'dateCreated' => $reply->created_at->toIso8601String(),
            'author' => [
                '@type' => 'Person',
                'name' => $reply->user->name,
                'url' => route('profile', $reply->user->username),
            ],
        ])->toArray();

    $breadcrumbs = \Diglactic\Breadcrumbs\Breadcrumbs::generate('discussion', $discussion);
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
      "@type": "DiscussionForumPosting",
      "headline": {!! Js::encode($discussion->title) !!},
      "text": {!! Js::encode(strip_tags($discussion->body)) !!},
      "datePublished": {!! Js::encode($discussion->created_at->toIso8601String()) !!},
      "dateModified": {!! Js::encode($discussion->updated_at->toIso8601String()) !!},
      "author": {
        "@type": "Person",
        "name": {!! Js::encode($discussion->user->name) !!},
        "url": {!! Js::encode(route('profile', $discussion->user->username)) !!}
      },
      "interactionStatistic": [
        {
          "@type": "InteractionCounter",
          "interactionType": "https://schema.org/CommentAction",
          "userInteractionCount": {{ $discussion->replies_count ?? 0 }}
        },
        {
          "@type": "InteractionCounter",
          "interactionType": "https://schema.org/LikeAction",
          "userInteractionCount": {{ $discussion->reactions_count ?? 0 }}
        }
      ],
      "comment": {!! Js::encode($comments, JSON_UNESCAPED_SLASHES) !!}
    },
    {
      "@type": "BreadcrumbList",
      "itemListElement": {!! Js::encode($breadcrumbItems, JSON_UNESCAPED_SLASHES) !!}
    }
  ]
}
</script>
