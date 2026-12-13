import { Head, Link } from '@inertiajs/react';
import { useRef, useState } from 'react';
import ListProductController from '@/actions/App/Http/Controllers/ListProductController';
import ProductList from '@/components/product-list';
import type { ProductPage } from '@/components/product-list';

type Filters = { search: string; in_stock: boolean };

export default function Products({
    products,
    filters = { search: '', in_stock: false },
}: {
    products: ProductPage;
    filters?: Filters;
}) {
    const [search, setSearch] = useState(filters.search);
    const [inStock, setInStock] = useState(filters.in_stock);
    const searchLink = useRef<HTMLAnchorElement>(null);

    return (
        <>
            <Head title="商品一覧" />
            <main className="min-h-screen bg-white px-4 py-8 text-slate-900 sm:px-8 dark:bg-slate-950 dark:text-slate-100">
                <div className="mx-auto max-w-5xl space-y-6">
                    <h1 className="text-2xl font-semibold">商品一覧</h1>
                    <form
                        className="flex flex-wrap items-end gap-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            searchLink.current?.click();
                        }}
                    >
                        <label className="grid gap-1 text-sm">
                            商品名
                            <input
                                name="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                maxLength={100}
                                placeholder="例：ノート"
                                className="rounded-lg border border-slate-300 bg-transparent px-3 py-2 dark:border-slate-700"
                            />
                        </label>
                        <label className="flex items-center gap-2 py-2 text-sm">
                            <input
                                type="checkbox"
                                name="in_stock"
                                checked={inStock}
                                onChange={(event) =>
                                    setInStock(event.target.checked)
                                }
                            />
                            在庫ありのみ
                        </label>
                        <Link
                            ref={searchLink}
                            href={ListProductController({
                                query: {
                                    search,
                                    in_stock: inStock ? '1' : '0',
                                },
                            })}
                            preserveScroll
                            className="rounded-lg bg-teal-700 px-4 py-2 text-sm text-white"
                        >
                            検索
                        </Link>
                    </form>
                    <ProductList products={products} />
                </div>
            </main>
        </>
    );
}
