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

namespace Sonata\AdminBundle\Datagrid;

use Sonata\AdminBundle\Admin\AdminInterface;
use Sonata\AdminBundle\Filter\FilterInterface;
use Symfony\Component\Form\FormView;

/**
 * Where the list shows each filter: in the row under the column headers or in the filter panel. A filter chooses with
 * its option "sonata_position" and, under a column of another name, with "sonata_column".
 *
 * Adapted from byteworks/sonata-theme-bundle (c) 2026 Byteworks GmbH, MIT license.
 *
 * @internal
 */
final class FilterPlacement
{
    public const PANEL = 'panel';
    public const COLUMN = 'column';

    private const SPECIAL_COLUMNS = [ListMapper::NAME_BATCH, ListMapper::NAME_SELECT, ListMapper::NAME_ACTIONS];

    /**
     * @param AdminInterface<object> $admin
     *
     * @return array{columns: array<string, FilterInterface>, panel: list<FilterInterface>}
     */
    public static function resolve(AdminInterface $admin, string $default, bool $modal): array
    {
        $columns = [];
        $panel = [];
        $listed = array_keys($admin->getList()->getElements());

        foreach ($admin->getDatagrid()->getFilters() as $filter) {
            $column = $filter->getOption('sonata_column') ?? $filter->getName();

            // the modal of an association field submits the panel form itself
            if (!$modal
                && self::COLUMN === $filter->getOption('sonata_position', $default)
                && false !== $filter->getOption('show_filter')
                && \in_array($column, $listed, true)
                && !\in_array($column, self::SPECIAL_COLUMNS, true)
                && !isset($columns[$column])
            ) {
                $columns[$column] = $filter;
            } else {
                $panel[] = $filter;
            }
        }

        return ['columns' => $columns, 'panel' => $panel];
    }

    /**
     * The filters of the panel, plus those of a column the list has not rendered (e.g. an overridden table header), so
     * none gets lost. Ask after the table is rendered.
     *
     * @param AdminInterface<object>                                                       $admin
     * @param array{columns: array<string, FilterInterface>, panel: list<FilterInterface>} $placement
     *
     * @return list<FilterInterface>
     */
    public static function panelFilters(AdminInterface $admin, array $placement, FormView $form): array
    {
        $filters = [];
        foreach ($admin->getDatagrid()->getFilters() as $filter) {
            $value = $form->children[$filter->getFormName()]->children['value'] ?? null;
            if (\in_array($filter, $placement['panel'], true) || null === $value || !$value->isRendered()) {
                $filters[] = $filter;
            }
        }

        return $filters;
    }
}
