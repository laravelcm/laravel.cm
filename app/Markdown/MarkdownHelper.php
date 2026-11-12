<?php

declare(strict_types=1);

namespace App\Markdown;

final class MarkdownHelper
{
    public static function parseLiquidTags(string $html): string
    {
        $matches = [];

        if (preg_match_all('/{% .* %}/', $html, $matches)) {
            foreach ($matches[0] as $match) {
                $matchArray = str($match)->replaceMatches('!\s+!', ' ')->explode(' ')->all();

                if (filled($matchArray[1])) {
                    switch ($matchArray[1]) {
                        case 'youtube':
                            $html = self::replaceYouTubeTag($html, $matchArray, $match);

                            break;
                        case 'codepen':
                            $html = self::replaceCodePenTag($html, $matchArray, $match);

                            break;
                        case 'codesandbox':
                            $html = self::replaceCodeSandboxTag($html, $matchArray, $match);

                            break;
                        case 'buymeacoffee':
                            $html = self::replaceBuyMeACoffeeTag($html, $matchArray, $match);

                            break;
                        case 'giphy':
                            $html = self::replaceGiphyTag($html, $matchArray, $match);

                            break;
                    }
                }
            }
        }

        return $html;
    }

    /**
     * @param  string[]  $tagArray
     */
    public static function replaceYouTubeTag(string $html, array $tagArray, string $original_string): string
    {
        if (isset($tagArray[2]) && preg_match('/^[\w-]+$/', $tagArray[2]) === 1) {
            $youtubeEmbed = '<div class="overflow-hidden rounded-lg"><iframe width="100%" height="399" src="https://www.youtube.com/embed/'.$tagArray[2].'" frameborder="0" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>';
            $html = str_replace($original_string, $youtubeEmbed, $html);
        }

        return $html;
    }

    /**
     * @param  string[]  $tagArray
     */
    public static function replaceCodePenTag(string $html, array $tagArray, string $original_string): string
    {
        $codepenEmbedURL = self::embedUrl(str_replace('/pen/', '/embed/', $tagArray[2] ?? ''), ['codepen.io']);
        $defaultTag = 'default-tab=result';

        if (isset($tagArray[3]) && $tagArray[3] !== '%}') {
            $defaultTag = $tagArray[3];
        }

        if ($codepenEmbedURL !== null && preg_match('/^[\w=,-]+$/', $defaultTag) === 1) {
            $codepenEmbed = '<div class="overflow-hidden border border-skin-light rounded-lg"><iframe loading="lazy" height="600" style="width: 100%;" scrolling="no" src="'.$codepenEmbedURL.'?height=600&theme-id=24057&'.$defaultTag.'" frameborder="no" allowtransparency="true" allowfullscreen="true"></iframe></div>';
            $html = str_replace($original_string, $codepenEmbed, $html);
        }

        return $html;
    }

    /**
     * @param  string[]  $tagArray
     */
    public static function replaceCodeSandboxTag(string $html, array $tagArray, string $original_string): string
    {
        $codesandbox = self::embedUrl($tagArray[2] ?? '', ['www.codesandbox.io', 'codesandbox.io']);

        if ($codesandbox !== null) {
            $codesandboxEmbed = '<iframe src="'.$codesandbox.'" style="width:100%; height:500px; border:0; border-radius: 4px; overflow:hidden;" title="rough-field-mykn0" allow="accelerometer; ambient-light-sensor; camera; encrypted-media; geolocation; gyroscope; hid; microphone; midi; payment; usb; vr; xr-spatial-tracking" sandbox="allow-forms allow-modals allow-popups allow-presentation allow-same-origin allow-scripts"></iframe>';
            $html = str_replace($original_string, $codesandboxEmbed, $html);
        }

        return $html;
    }

    /**
     * @param  string[]  $tagArray
     */
    public static function replaceBuyMeACoffeeTag(string $html, array $tagArray, string $original_string): string
    {
        if (isset($tagArray[2]) && preg_match('/^[\w.-]+$/', $tagArray[2]) === 1) {
            $buyMeACoffee = $tagArray[2];
            $bmcEmbed = '<div class="text-center"><a href="https://buymeacoffee.com/'.$buyMeACoffee.'"><img style="max-height: 90px;" src="https://cdn.devdojo.com/assets/img/buymeacoffee.png" alt="Buy Me A Coffee '.$buyMeACoffee.'"></a></div>';
            $html = str_replace($original_string, $bmcEmbed, $html);
        }

        return $html;
    }

    /**
     * @param  string[]  $tagArray
     */
    public static function replaceGiphyTag(string $html, array $tagArray, string $original_string): string
    {
        $giphyEmbedURL = self::embedUrl($tagArray[2] ?? '', ['giphy.com', 'www.giphy.com']);

        if ($giphyEmbedURL !== null) {
            $giphyEmbed = '<div style="width:100%;height:0;padding-bottom:56%;position:relative;display:block"><iframe src="'.$giphyEmbedURL.'" width="100%" height="100%" style="position:absolute" frameBorder="0" class="giphy-embed" allowFullScreen></iframe></p></div>';
            $html = str_replace($original_string, $giphyEmbed, $html);
        }

        return $html;
    }

    /**
     * @param  string[]  $allowedHosts
     */
    private static function embedUrl(string $url, array $allowedHosts): ?string
    {
        $parts = parse_url(html_entity_decode($url));

        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https' || ! in_array($parts['host'] ?? null, $allowedHosts, true)) {
            return null;
        }

        return e($url, false);
    }
}
