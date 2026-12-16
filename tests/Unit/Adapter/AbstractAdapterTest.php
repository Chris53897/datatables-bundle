<?php

/*
 * Symfony DataTables Bundle
 * (c) Omines Internetbureau B.V. - https://omines.nl/
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Tests\Unit\Adapter;

use Omines\DataTablesBundle\Adapter\AbstractAdapter;
use Omines\DataTablesBundle\Adapter\AdapterQuery;
use Omines\DataTablesBundle\Adapter\ResultSetInterface;
use Omines\DataTablesBundle\Column\AbstractColumn;
use Omines\DataTablesBundle\Column\TextColumn;
use Omines\DataTablesBundle\DataTable;
use Omines\DataTablesBundle\Exporter\DataTableExporterManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;

class AbstractAdapterTest extends TestCase
{
    public function testEachValueIsReadOnce(): void
    {
        $row = new AbstractAdapterTestRow('Alice');

        $data = iterator_to_array($this->getData([$row], ['name' => 'name'])->getData());

        $this->assertSame([['name' => 'Alice']], $data);
        $this->assertSame(1, $row->reads);
    }

    public function testAValueThatCannotBeReadIsNull(): void
    {
        $row = new AbstractAdapterTestRow('Alice');

        $data = iterator_to_array($this->getData([$row], ['parent' => 'parent.name', 'unknown' => 'unknown'])->getData());

        $this->assertSame([['parent' => '', 'unknown' => '']], $data);
    }

    /**
     * @param object[]              $rows
     * @param array<string, string> $propertyPaths
     */
    private function getData(array $rows, array $propertyPaths): ResultSetInterface
    {
        $datatable = new DataTable($this->createMock(EventDispatcher::class), $this->createMock(DataTableExporterManager::class));
        foreach ($propertyPaths as $name => $propertyPath) {
            $datatable->add($name, TextColumn::class, ['propertyPath' => $propertyPath]);
        }
        $datatable->handleRequest(Request::create('/', Request::METHOD_POST, ['_dt' => $datatable->getName()]));

        $adapter = new class($rows) extends AbstractAdapter {
            /** @param object[] $rows */
            public function __construct(private readonly array $rows)
            {
                parent::__construct();
            }

            public function configure(array $options): void
            {
            }

            protected function prepareQuery(AdapterQuery $query): void
            {
                $query->setTotalRows(\count($this->rows))->setFilteredRows(\count($this->rows));
            }

            protected function mapPropertyPath(AdapterQuery $query, AbstractColumn $column): ?string
            {
                return null;
            }

            protected function getResults(AdapterQuery $query): \Traversable
            {
                yield from $this->rows;
            }
        };

        return $adapter->getData($datatable->getState());
    }
}

class AbstractAdapterTestRow
{
    public int $reads = 0;

    public ?AbstractAdapterTestRow $parent = null;

    public function __construct(private readonly string $name)
    {
    }

    public function getName(): string
    {
        ++$this->reads;

        return $this->name;
    }
}
