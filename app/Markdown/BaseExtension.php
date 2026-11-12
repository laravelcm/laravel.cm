<?php

declare(strict_types=1);

namespace App\Markdown;

use Closure;
use Illuminate\Support\Str;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Util\Xml;
use Torchlight\Block;
use Torchlight\Torchlight;

abstract class BaseExtension
{
    public static array $torchlightBlocks = [];

    /**
     * @var callable|null
     */
    protected $customBlockRenderer;

    /**
     * @return array<class-string<Node>>
     */
    abstract protected function codeNodes(): array;

    abstract protected function getLiteralContent(Node $node): string;

    public function onDocumentParsed(DocumentParsedEvent $event): void
    {
        $walker = $event->getDocument()->walker();

        while ($event = $walker->next()) {
            $node = $event->getNode();

            if (! $this->isCodeNode($node)) {
                continue;
            }

            if (! $event->isEntering()) {
                continue;
            }

            $block = $this->makeTorchlightBlock($node);

            static::$torchlightBlocks[$block->hash()] = $block;
        }

        Torchlight::highlight(static::$torchlightBlocks);
    }

    public function useCustomBlockRenderer(callable $callback): self
    {
        $this->customBlockRenderer = $callback;

        return $this;
    }

    public function defaultBlockRenderer(): Closure
    {
        return function (Block $block): string {
            $inner = '';

            $blocks = $block->clones();
            array_unshift($blocks, $block);

            foreach ($blocks as $block) {
                $inner .= sprintf("<code %sclass='%s' style='%s'>%s</code>", $block->attrsAsString(), $block->classes, $block->styles, $block->highlighted);
            }

            return sprintf('<pre>%s</pre>', $inner);
        };
    }

    protected function bind(EnvironmentBuilderInterface $environment, string $renderMethod): void
    {
        $environment->addEventListener(DocumentParsedEvent::class, [$this, 'onDocumentParsed']);

        foreach ($this->codeNodes() as $blockType) {
            $environment->{$renderMethod}($blockType, $this, 10);
        }
    }

    protected function isCodeNode(Node $node): bool
    {
        return in_array(get_class($node), $this->codeNodes(), true);
    }

    protected function makeTorchlightBlock(Node $node): Block
    {
        return Block::make()
            ->language($this->getLanguage($node))
            ->theme($this->getTheme($node))
            ->code($this->getContent($node));
    }

    protected function renderNode(Node $node): mixed
    {
        $hash = $this->makeTorchlightBlock($node)->hash();

        if (array_key_exists($hash, static::$torchlightBlocks)) {
            $renderer = $this->customBlockRenderer ?? $this->defaultBlockRenderer();

            return call_user_func($renderer, static::$torchlightBlocks[$hash]);
        }

        return null;
    }

    protected function getContent(Node $node): string
    {
        $content = $this->getLiteralContent($node);

        if (! Str::contains($content, '<<<')) {
            return $content;
        }

        $file = mb_trim(Str::after($content, '<<<'));

        if (count(explode("\n", $file)) > 1) {
            return $content;
        }

        $file = head(explode(' ', $file));

        return Torchlight::processFileContents($file) ?: $content;
    }

    /**
     * @return string[]
     */
    protected function getInfo(Node $node): array
    {
        if (! $this->isCodeNode($node) || ! $node instanceof FencedCode) {
            return [];
        }

        return $node->getInfoWords();
    }

    protected function getLanguage(Node $node): ?string
    {
        $language = $this->getInfo($node)[0] ?? null;

        return $language ? Xml::escape($language) : null;
    }

    /**
     * @return string|mixed
     */
    protected function getTheme(Node $node): mixed
    {
        foreach ($this->getInfo($node) as $item) {
            if (Str::startsWith($item, 'theme:')) {
                return Str::after($item, 'theme:');
            }
        }

        return null;
    }
}
