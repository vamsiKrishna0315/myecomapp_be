# Fix: Category Product Listing & Category Click Navigation

## Problem Summary
1. **Live vs Local Data Rendering:** In live environments, clicking a category (e.g. `/category/chicken`) fetched 6 items from the backend, but the frontend discarded the items and rendered "No products found". This was caused by strict ID/name matching in `CategoryPageClient.jsx` and database collation differences between MySQL and PostgreSQL in `CategoryController.php`.
2. **Product Detail Category Link:** Clicking the category title on a product details page did not navigate to the corresponding category page because it was rendered as plain text rather than a Next.js `Link`.

---

## 1. Frontend Fix: Resilient Product Extraction in Category Client

### File: `components/Category/CategoryPageClient.jsx` (in `myecomapp_fe`)

#### Target Location:
Inside `const products = useMemo(() => { ... })` around lines 145–170.

#### Replacement:
Replace the payload parsing and backend product matching block:

```javascript
  const products = useMemo(() => {
    const payload = categoryResponse?.data;
    let backendProducts = [];

    if (Array.isArray(payload)) {
      // 1. If the payload is directly a flat array of products (each item has a name/price/sku and no .products array)
      if (payload.length > 0 && (payload[0]?.price != null || payload[0]?.sku != null || (!payload[0]?.products && payload[0]?.name))) {
        backendProducts = payload;
      } else {
        // 2. Try matching the selected category by ID, name, or type
        const categoryMatch = payload.find(
          (category) =>
            String(category.id) === String(selectedCategory?.id) ||
            (category.category_name || "").trim().toLowerCase() === (selectedCategory?.category_name || "").trim().toLowerCase() ||
            (category.category_type || "").trim().toLowerCase() === (selectedCategory?.category_type || "").trim().toLowerCase()
        );

        if (categoryMatch?.products?.length) {
          backendProducts = categoryMatch.products;
        } else {
          // 3. Fallback: Extract all products across all returned categories
          backendProducts = payload.flatMap((cat) => (Array.isArray(cat.products) ? cat.products : (cat.name ? [cat] : [])));
        }
      }
    } else if (payload?.products && Array.isArray(payload.products)) {
      backendProducts = payload.products;
    }

    if (comboItems.length > 0) {
      const productLookup = new Map();

      [...allSiteProducts, ...backendProducts].forEach((product) => {
        const productId = Number(product?.id);
        if (Number.isInteger(productId) && !productLookup.has(productId)) {
          productLookup.set(productId, product);
        }
      });

      return comboItems
        .map((comboItem, index) => {
          const product = productLookup.get(Number(comboItem.product_id));

          if (!product) {
            return null;
          }

          return {
            ...product,
            name: comboItem.name || product.name,
            combo_item: comboItem,
            combo_key: `${comboItem.product_id}-${index}`,
          };
        })
        .filter(Boolean);
    }

    if (backendProducts.length) {
      return backendProducts;
    }

    const fallbackProducts = selectedCategory?.products || [];
    return fallbackProducts;
  }, [allSiteProducts, categoryResponse, comboItems, selectedCategory]);
```

---

## 2. Frontend Fix: Make Category Clickable on Product Detail Page

### File: `components/ProductPage/ProductDetailPageClient.jsx` (in `myecomapp_fe`)

#### Step A: Ensure `buildCategoryRoutePath` is imported at the top:
```javascript
import { buildCategoryRoutePath } from "../../utils/seo";
```

#### Step B: Wrap the category text in a Link:
Find lines 240–246:
```jsx
{product.category && (
  <Text color="gray.600" fontSize="md" mb={2}>
    {product.category.category_name || product.category}
  </Text>
)}
```

Replace with:
```jsx
{product.category && (
  <Link
    href={buildCategoryRoutePath(
      typeof product.category === "object"
        ? product.category
        : { category_name: product.category, category_type: product.category }
    )}
    style={{ textDecoration: "none" }}
  >
    <Text
      color="gray.600"
      fontSize="md"
      mb={2}
      display="inline-block"
      cursor="pointer"
      _hover={{ color: "#D11243", textDecoration: "underline" }}
    >
      {product.category.category_name || product.category}
    </Text>
  </Link>
)}
```

---

## 3. Frontend Fix (Optional): Make Category Clickable on Product Cards

### File: `components/ProductCardWithUnits.jsx` (in `myecomapp_fe`)

#### Step A: Import `Link` and `buildCategoryRoutePath`:
```javascript
import Link from "next/link";
import { buildCategoryRoutePath } from "../utils/seo";
```

#### Step B: Wrap the category text in a Link:
Find lines 103–107:
```jsx
{/* Category */}
<Text fontSize="sm" color="gray.500" fontWeight="600">
  {product.category}
</Text>
```

Replace with:
```jsx
{/* Category */}
{product.category && (
  <Link
    href={buildCategoryRoutePath(
      typeof product.category === "object"
        ? product.category
        : { category_name: product.category, category_type: product.category }
    )}
    style={{ textDecoration: "none" }}
  >
    <Text
      fontSize="sm"
      color="gray.500"
      fontWeight="600"
      display="inline-block"
      cursor="pointer"
      _hover={{ color: "#D11243", textDecoration: "underline" }}
    >
      {typeof product.category === "object" ? (product.category.category_name || product.category.name) : product.category}
    </Text>
  </Link>
)}
```

---

## 4. Backend Fix: Case-Insensitive Category Query in Laravel

### File: `app/Http/Controllers/Api/V1/Category/CategoryController.php` (in `myecomapp_be`)

#### Target Location:
Inside `public function index(Request $request): JsonResponse` around lines 35–45.

#### Replacement:
Replace the `whereIn('category_name', $categoryNames)` query:

```php
            $categories = Category::with([
                'meta',
                'products' => function ($query) {
                    $query->visibleForCatalog()->with(['cuttypes', 'meta']);
                },
            ])
                ->where('status', 1)
                ->where(function ($query) use ($categoryNames) {
                    foreach ($categoryNames as $name) {
                        $trimmed = strtolower(trim((string) $name));
                        $query->orWhereRaw('LOWER(category_name) = ?', [$trimmed])
                              ->orWhereRaw('LOWER(category_type) = ?', [$trimmed]);
                    }
                })
                ->get();
```

---

## Verification Steps
1. Navigate to `/category/chicken` in the frontend on the live environment and ensure products populate immediately from the `POST /api/v1/customer/category` response.
2. Open any individual product page (e.g. `/product/1-chicken-curry-cut`).
3. Click on the category label located right below the product title.
4. Verify that it navigates smoothly to the category page listing all products of that category.
