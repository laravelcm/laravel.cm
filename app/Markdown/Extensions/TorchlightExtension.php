<?php

declare(strict_types=1);

namespace App\Markdown\Extensions;

use App\Markdown\BaseExtension;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use Stringable;

final class TorchlightExtension extends BaseExtension implements ExtensionInterface, NodeRendererInterface
{
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $this->bind($environment, 'addRenderer');
    }

    /**
     * @return mixed|string|Stringable|null
     */
    public function render(Node $node, ChildNodeRendererInterface $childRenderer)
    {
        return $this->renderNode($node);
    }

    /**
     * @return string[]
     */
    protected function codeNodes(): array
    {
        return [
            FencedCode::class,
            IndentedCode::class,
        ];
    }

    protected function getLiteralContent(Node $node): string
    {
        /** @var FencedCode|IndentedCode $node */
        return $node->getLiteral();
    }
}
