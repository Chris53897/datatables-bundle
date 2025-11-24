<?php

use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services
        ->defaults()
        ->autowire()
        ->autoconfigure()
        ->private();

    // --- Adapters ---
    $services->set(Omines\DataTablesBundle\Adapter\ArrayAdapter::class);

    $services->set(Omines\DataTablesBundle\Adapter\Doctrine\ORMAdapter::class)
        ->args([new Reference('doctrine', ContainerInterface::EXCEPTION_ON_INVALID_REFERENCE)]);

    $services->set(Omines\DataTablesBundle\Adapter\Doctrine\FetchJoinORMAdapter::class)
        ->arg(0, (new Reference('doctrine', ContainerInterface::EXCEPTION_ON_INVALID_REFERENCE)));

    // --- Columns ---
    $services->set(Omines\DataTablesBundle\Column\TwigColumn::class)
        ->arg(0, (new Reference('twig', ContainerInterface::EXCEPTION_ON_INVALID_REFERENCE)));

    $services->set(Omines\DataTablesBundle\Column\TwigStringColumn::class)
        ->arg(0, (new Reference('twig', ContainerInterface::EXCEPTION_ON_INVALID_REFERENCE)));

    // --- Exporters ---
    $services->set(Omines\DataTablesBundle\Exporter\DataTableExporterCollection::class)
        ->arg(0, new TaggedIteratorArgument('datatables.exporter'));

    $services->set(Omines\DataTablesBundle\Exporter\DataTableExporterManager::class)
        ->arg(0, new Reference(Omines\DataTablesBundle\Exporter\DataTableExporterCollection::class))
        ->arg(1, new Reference('translator'));

    $services->set(Omines\DataTablesBundle\Exporter\Excel\ExcelExporter::class)
        ->tag('datatables.exporter');

    $services->set(Omines\DataTablesBundle\Exporter\Excel\ExcelOpenSpoutExporter::class)
        ->tag('datatables.exporter');

    $services->set(Omines\DataTablesBundle\Exporter\Csv\CsvExporter::class)
        ->tag('datatables.exporter');

    // --- Factory ---
    $services->set(Omines\DataTablesBundle\DataTableFactory::class)
        ->public()
        ->args([
            '%datatables.config%',
            new Reference('datatables.renderer'),
            new Reference(Omines\DataTablesBundle\DependencyInjection\Instantiator::class),
            new Reference('event_dispatcher'),
        ]);

    // --- Support services ---
    $services->set(Omines\DataTablesBundle\DependencyInjection\Instantiator::class);

    $services->set(Omines\DataTablesBundle\Twig\DataTablesExtension::class);

    $services->set(Omines\DataTablesBundle\Twig\TwigRenderer::class)
        ->arg(0, new Reference('twig', ContainerInterface::EXCEPTION_ON_INVALID_REFERENCE));
};