import { Link } from '@inertiajs/react';

type Product = {
    id: number;
    name: string;
    price: number;
    stock: number;
    image_url: string | null;
    category?: { id: number; name: string } | null;
};

export type ProductPage = {
    data: Product[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export default function ProductList({ products }: { products: ProductPage }) {
    return (
        <section className="space-y-4">
            <div className="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                <table className="w-full text-left text-sm">
                    <thead className="bg-slate-100 dark:bg-slate-800">
                        <tr>
                            <th className="p-3">画像</th>
                            <th className="p-3">ID</th>
                            <th className="p-3">商品名</th>
                            <th className="p-3">カテゴリ</th>
                            <th className="p-3">価格</th>
                            <th className="p-3">在庫</th>
                        </tr>
                    </thead>
                    <tbody>
                        {products.data.map((product) => (
                            <tr
                                key={product.id}
                                className="border-t border-slate-200 dark:border-slate-700"
                            >
                                <td className="p-3">
                                    {product.image_url && (
                                        <img
                                            src={product.image_url}
                                            alt="商品用の仮画像"
                                            width={64}
                                            height={48}
                                            loading="lazy"
                                            referrerPolicy="no-referrer"
                                            className="h-12 w-16 rounded object-cover"
                                        />
                                    )}
                                </td>
                                <td className="p-3">{product.id}</td>
                                <td className="p-3">{product.name}</td>
                                <td className="p-3">
                                    {product.category?.name ?? '未登録'}
                                </td>
                                <td className="p-3">
                                    ¥{product.price.toLocaleString()}
                                </td>
                                <td className="p-3">{product.stock}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
                {products.data.length === 0 && (
                    <p className="p-4 text-sm text-slate-500">
                        商品はありません。
                    </p>
                )}
            </div>
            <nav
                aria-label="商品一覧のページ送り"
                className="flex items-center justify-between gap-3 text-sm"
            >
                <p>
                    全{products.total.toLocaleString()}件 ·{' '}
                    {products.current_page} / {products.last_page}ページ
                </p>
                <div className="flex gap-3">
                    {products.prev_page_url && (
                        <Link
                            href={products.prev_page_url}
                            preserveScroll
                            className="rounded-lg border border-slate-300 px-4 py-2 dark:border-slate-700"
                        >
                            前へ
                        </Link>
                    )}
                    {products.next_page_url && (
                        <Link
                            href={products.next_page_url}
                            preserveScroll
                            className="rounded-lg bg-teal-700 px-4 py-2 text-white"
                        >
                            次へ
                        </Link>
                    )}
                </div>
            </nav>
        </section>
    );
}
