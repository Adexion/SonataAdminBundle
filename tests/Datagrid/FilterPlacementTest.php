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

namespace Sonata\AdminBundle\Tests\Datagrid;

use PHPUnit\Framework\TestCase;
use Sonata\AdminBundle\Admin\AdminInterface;
use Sonata\AdminBundle\Datagrid\DatagridInterface;
use Sonata\AdminBundle\Datagrid\FilterPlacement;
use Sonata\AdminBundle\FieldDescription\FieldDescriptionCollection;
use Sonata\AdminBundle\FieldDescription\FieldDescriptionInterface;
use Sonata\AdminBundle\Filter\FilterInterface;
use Symfony\Component\Form\FormView;

final class FilterPlacementTest extends TestCase
{
    public function testFiltersStayInThePanelByDefault(): void
    {
        $title = $this->filter('title');

        $placement = FilterPlacement::resolve($this->admin([$title], ['title']), FilterPlacement::PANEL, false);

        static::assertSame([], $placement['columns']);
        static::assertSame([$title], $placement['panel']);
    }

    public function testFilterGoesUnderItsColumn(): void
    {
        $title = $this->filter('title', ['sonata_position' => 'column']);
        $writer = $this->filter('writer', ['sonata_position' => 'column', 'sonata_column' => 'author']);

        $placement = FilterPlacement::resolve($this->admin([$title, $writer], ['title', 'author']), FilterPlacement::PANEL, false);

        static::assertSame(['title' => $title, 'author' => $writer], $placement['columns']);
        static::assertSame([], $placement['panel']);
    }

    public function testDefaultPositionCanBeOverriddenByAFilter(): void
    {
        $title = $this->filter('title');
        $author = $this->filter('author', ['sonata_position' => 'panel']);

        $placement = FilterPlacement::resolve($this->admin([$title, $author], ['title', 'author']), FilterPlacement::COLUMN, false);

        static::assertSame(['title' => $title], $placement['columns']);
        static::assertSame([$author], $placement['panel']);
    }

    public function testFiltersWithoutAColumnOrHiddenOrInAModalStayInThePanel(): void
    {
        $missing = $this->filter('missing');
        $hidden = $this->filter('title', ['show_filter' => false]);
        $admin = $this->admin([$missing, $hidden], ['title']);

        static::assertSame([$missing, $hidden], FilterPlacement::resolve($admin, FilterPlacement::COLUMN, false)['panel']);

        $title = $this->filter('title');
        static::assertSame([$title], FilterPlacement::resolve($this->admin([$title], ['title']), FilterPlacement::COLUMN, true)['panel']);
    }

    public function testColumnFilterTheListDidNotRenderReturnsToThePanel(): void
    {
        $title = $this->filter('title', ['sonata_position' => 'column']);
        $admin = $this->admin([$title], ['title']);
        $placement = FilterPlacement::resolve($admin, FilterPlacement::PANEL, false);

        $form = new FormView();
        $field = new FormView($form);
        $value = new FormView($field);
        $field->children['value'] = $value;
        $form->children['title'] = $field;

        static::assertSame([$title], FilterPlacement::panelFilters($admin, $placement, $form));

        $value->setRendered();

        static::assertSame([], FilterPlacement::panelFilters($admin, $placement, $form));
    }

    /**
     * @param array<string, mixed> $options
     */
    private function filter(string $name, array $options = []): FilterInterface
    {
        $filter = static::createStub(FilterInterface::class);
        $filter->method('getName')->willReturn($name);
        $filter->method('getFormName')->willReturn($name);
        $filter->method('getOption')->willReturnCallback(
            static fn (string $key, mixed $default = null): mixed => $options[$key] ?? $default
        );

        return $filter;
    }

    /**
     * @param list<FilterInterface> $filters
     * @param list<string>          $columns
     *
     * @return AdminInterface<object>
     */
    private function admin(array $filters, array $columns): AdminInterface
    {
        $list = new FieldDescriptionCollection();
        foreach ($columns as $column) {
            $fieldDescription = static::createStub(FieldDescriptionInterface::class);
            $fieldDescription->method('getName')->willReturn($column);
            $list->add($fieldDescription);
        }

        $datagrid = static::createStub(DatagridInterface::class);
        $datagrid->method('getFilters')->willReturn($filters);

        $admin = static::createStub(AdminInterface::class);
        $admin->method('getDatagrid')->willReturn($datagrid);
        $admin->method('getList')->willReturn($list);

        return $admin;
    }
}
