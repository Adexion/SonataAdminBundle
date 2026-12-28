<?php

declare(strict_types=1);

/*
 * This file is part of the Sonata Project package.
 *
 * (c) Thomas Rabaix <thomas.rabaix@sonata-project.org>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Sonata\AdminBundle\Twig\Extension;

use Sonata\AdminBundle\Admin\AdminInterface;
use Sonata\AdminBundle\Datagrid\FilterPlacement;
use Sonata\AdminBundle\Filter\FilterInterface;
use Sonata\AdminBundle\SonataConfiguration;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class FilterPlacementExtension extends AbstractExtension
{
    public function __construct(private SonataConfiguration $sonataConfiguration)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('sonata_filter_placement', $this->filterPlacement(...)),
            new TwigFunction('sonata_panel_filters', FilterPlacement::panelFilters(...)),
        ];
    }

    /**
     * @param AdminInterface<object> $admin
     *
     * @return array{columns: array<string, FilterInterface>, panel: list<FilterInterface>}
     */
    public function filterPlacement(AdminInterface $admin, bool $modal = false): array
    {
        return FilterPlacement::resolve($admin, $this->sonataConfiguration->getOption('filter_position'), $modal);
    }
}
