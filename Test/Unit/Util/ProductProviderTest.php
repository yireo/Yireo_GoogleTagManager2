<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Util;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\Data\ProductSearchResultsInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Exception\NotUsingSetProductSkusException;
use Yireo\GoogleTagManager2\Util\ProductProvider;

class ProductProviderTest extends TestCase
{
    private ProductRepositoryInterface&MockObject $productRepository;
    private SearchCriteriaBuilder&MockObject $searchCriteriaBuilder;
    private ProductProvider $productProvider;

    protected function setUp(): void
    {
        $this->productRepository = $this->createMock(ProductRepositoryInterface::class);
        $this->searchCriteriaBuilder = $this->createMock(SearchCriteriaBuilder::class);
        $this->productProvider = new ProductProvider($this->productRepository, $this->searchCriteriaBuilder);
    }

    public function testThrowsWhenNoSkusHaveBeenRequested(): void
    {
        $this->productRepository->expects($this->never())->method('getList');

        $this->expectException(NotUsingSetProductSkusException::class);
        $this->productProvider->getLoadedProducts();
    }

    public function testLoadsDistinctSkusInBatchesAndOnlyQueriesUncachedSkus(): void
    {
        $shirt = $this->createProduct('shirt');
        $hat = $this->createProduct('hat');
        $scarf = $this->createProduct('scarf');
        $firstCriteria = $this->createMock(SearchCriteria::class);
        $nextCriteria = $this->createMock(SearchCriteria::class);
        $firstResults = $this->createMock(ProductSearchResultsInterface::class);
        $firstResults->method('getItems')->willReturn([$shirt, $hat]);
        $nextResults = $this->createMock(ProductSearchResultsInterface::class);
        $nextResults->method('getItems')->willReturn([$scarf]);

        $pageSizes = [];
        $filters = [];
        $queriedCriteria = [];
        $this->searchCriteriaBuilder->expects($this->exactly(2))->method('setPageSize')->willReturnCallback(
            function (int $pageSize) use (&$pageSizes): SearchCriteriaBuilder {
                $pageSizes[] = $pageSize;

                return $this->searchCriteriaBuilder;
            }
        );
        $this->searchCriteriaBuilder->expects($this->exactly(2))->method('addFilter')->willReturnCallback(
            function (string $field, array $value, string $condition) use (&$filters): SearchCriteriaBuilder {
                $filters[] = [$field, $value, $condition];

                return $this->searchCriteriaBuilder;
            }
        );
        $this->searchCriteriaBuilder->expects($this->exactly(2))->method('create')->willReturn(
            $firstCriteria,
            $nextCriteria
        );
        $this->productRepository->expects($this->exactly(2))->method('getList')->willReturnCallback(
            static function (SearchCriteria $criteria) use (
                &$queriedCriteria,
                $firstCriteria,
                $firstResults,
                $nextResults
            ): ProductSearchResultsInterface {
                $queriedCriteria[] = $criteria;

                return $criteria === $firstCriteria ? $firstResults : $nextResults;
            }
        );

        $this->productProvider->addProductSkus(['shirt', 'hat']);
        $this->productProvider->addProductSkus(['hat']);
        $this->assertSame(['shirt' => $shirt, 'hat' => $hat], $this->productProvider->getLoadedProducts());

        $this->productProvider->addProductSkus(['scarf']);
        $this->assertSame(
            ['shirt' => $shirt, 'hat' => $hat, 'scarf' => $scarf],
            $this->productProvider->getLoadedProducts()
        );
        $this->assertSame($hat, $this->productProvider->getBySku('hat'));

        $this->assertSame([2, 1], $pageSizes);
        $this->assertSame([['sku', ['shirt', 'hat'], 'IN'], ['sku', [2 => 'scarf'], 'IN']], $filters);
        $this->assertSame([$firstCriteria, $nextCriteria], $queriedCriteria);
    }

    public function testGetBySkuUsesAnAlreadyLoadedProductWithoutQueryingTheRepository(): void
    {
        $hat = $this->createProduct('hat');
        $this->productProvider->addProductToLoadedProducts($this->createProduct('hat'));
        $this->productProvider->addProductToLoadedProducts($hat);
        $this->productRepository->expects($this->never())->method('getList');

        $this->assertSame($hat, $this->productProvider->getBySku('hat'));
    }

    public function testGetBySkuThrowsWhenTheRepositoryDoesNotReturnTheRequestedSku(): void
    {
        $criteria = $this->createMock(SearchCriteria::class);
        $results = $this->createMock(ProductSearchResultsInterface::class);
        $results->method('getItems')->willReturn([]);
        $this->searchCriteriaBuilder->expects($this->once())->method('setPageSize')->with(1)
            ->willReturnSelf();
        $this->searchCriteriaBuilder->expects($this->once())->method('addFilter')->with('sku', ['missing'], 'IN')
            ->willReturnSelf();
        $this->searchCriteriaBuilder->expects($this->once())->method('create')->willReturn($criteria);
        $this->productRepository->expects($this->once())->method('getList')->with($criteria)->willReturn($results);

        $this->expectException(NoSuchEntityException::class);
        $this->expectExceptionMessage('No product with sku "missing"');
        $this->productProvider->getBySku('missing');
    }

    private function createProduct(string $sku): ProductInterface
    {
        $product = $this->createMock(ProductInterface::class);
        $product->method('getSku')->willReturn($sku);

        return $product;
    }
}
