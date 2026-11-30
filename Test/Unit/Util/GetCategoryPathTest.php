<?php declare(strict_types=1);

namespace Yireo\GoogleTagManager2\Test\Unit\Util;

use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\GoogleTagManager2\Util\GetCategoryPath;

class GetCategoryPathTest extends TestCase
{
    private CategoryRepositoryInterface&MockObject $categoryRepository;
    private GetCategoryPath $getCategoryPath;

    protected function setUp(): void
    {
        $this->categoryRepository = $this->createMock(CategoryRepositoryInterface::class);
        $this->getCategoryPath = new GetCategoryPath($this->categoryRepository);
    }

    public function testReturnsDirectWithoutACategory(): void
    {
        $this->categoryRepository->expects($this->never())->method('get');

        $this->assertSame('direct', $this->getCategoryPath->getCategoryPath());
    }

    public function testReturnsEmptyPathForRootCategories(): void
    {
        $category = $this->createMock(Category::class);
        $category->method('getPath')->willReturn('1/2');
        $this->categoryRepository->expects($this->never())->method('get');

        $this->assertSame('', $this->getCategoryPath->getCategoryPath($category));
    }

    public function testJoinsCategoryNamesSkippingRootsAndMissingCategories(): void
    {
        $category = $this->createMock(Category::class);
        $category->method('getPath')->willReturn('1/2/10/11/12');
        $department = $this->createMock(Category::class);
        $department->method('getName')->willReturn('Clothing');
        $leaf = $this->createMock(Category::class);
        $leaf->method('getName')->willReturn('Shirts');

        $requestedIds = [];
        $this->categoryRepository->expects($this->exactly(3))->method('get')->willReturnCallback(
            static function (string $id) use ($department, $leaf, &$requestedIds): Category {
                $requestedIds[] = $id;

                return match ($id) {
                    '10' => $department,
                    '12' => $leaf,
                    default => throw new NoSuchEntityException(new Phrase('Category not found')),
                };
            }
        );

        $this->assertSame('Clothing/Shirts', $this->getCategoryPath->getCategoryPath($category));
        $this->assertSame(['10', '11', '12'], $requestedIds);
    }
}
