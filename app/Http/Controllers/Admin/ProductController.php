<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = $this->filtered($request)->latest()->paginate(20)->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([]);
        }

        return response()->json(Product::where('title', 'like', "%{$q}%")->latest()->limit(10)->get()->map(fn ($p) => [
            'title' => $p->title,
            'price' => '₹'.number_format($p->price, 0),
            'image' => $p->image_url,
            'url' => route('admin.products.edit', $p),
        ]));
    }

    public function create()
    {
        return view('admin.products.form', ['product' => new Product(['status' => 'available']), 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $ids = $data['category_ids'];
        unset($data['category_ids']);
        $this->applyToday($data);
        $product = Product::create($data);
        $product->categories()->sync($ids);
        $this->saveGallery($request, $product);

        return redirect()->route('admin.products.index')->with('ok', 'Product added.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', ['product' => $product, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, false);
        $ids = $data['category_ids'];
        unset($data['category_ids']);
        if (isset($data['image']) && $product->image) {
            Storage::disk('public')->delete($product->image);
        }
        $this->applyToday($data, $product);
        $product->update($data);
        $product->categories()->sync($ids);
        foreach ($product->images()->whereIn('id', (array) $request->input('remove_images', []))->get() as $img) {
            Storage::disk('public')->delete($img->path);
            $img->delete();
        }
        $this->saveGallery($request, $product);

        return redirect()->route('admin.products.index')->with('ok', 'Product updated.');
    }

    public function status(Request $request, Product $product)
    {
        $request->validate(['status' => ['required', Rule::in(array_keys(Product::STATUSES))]]);
        $product->update(['status' => $request->status]);

        return back()->with('ok', 'Status updated.');
    }

    public function today(Product $product)
    {
        $product->update(['is_today' => ! $product->is_today, 'today_at' => ! $product->is_today ? now() : null]);

        return back()->with('ok', $product->is_today ? "Added to Today's Upload." : "Removed from Today's Upload.");
    }

    public function destroy(Product $product)
    {
        foreach ($product->images as $img) {
            Storage::disk('public')->delete($img->path);
        }
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
        $product->delete();

        return back()->with('ok', 'Product deleted.');
    }

    /**
     * Download the (filtered) product list as an Excel file:
     * Category, Product name, Qty, Price, Qty × Price, with a total row at the end.
     */
    public function export(Request $request): BinaryFileResponse
    {
        $products = $this->filtered($request)->without('images')->get()
            ->map(fn (Product $p) => [
                'category' => $p->categories->pluck('name')->sort()->join(', '),
                'title' => $p->title,
                'qty' => (int) $p->qty,
                'price' => (float) $p->price,
            ])
            ->sortBy([['category', 'asc'], ['title', 'asc']])
            ->values();

        $rows = [[['Category', 1], ['Product name', 1], ['Qty', 1], ['Price', 1], ['Qty × Price', 1]]];
        foreach ($products as $p) {
            $rows[] = [[$p['category'], 0], [$p['title'], 0], [$p['qty'], 0], [$p['price'], 2], [$p['qty'] * $p['price'], 2]];
        }
        $rows[] = [['Total', 1], ['', 1], [$products->sum('qty'), 1], ['', 1], [$products->sum(fn ($p) => $p['qty'] * $p['price']), 3]];

        $path = $this->writeXlsx($rows, [28, 60, 10, 14, 16]);

        return response()->download($path, 'products-'.now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /**
     * Products matching the list filters (search, status, category).
     */
    private function filtered(Request $request): Builder
    {
        return Product::with('categories')
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->q.'%'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('category'), fn ($q) => $q->whereHas('categories', fn ($c) => $c->where('categories.id', $request->category)));
    }

    /**
     * Write a one-sheet .xlsx file and return its temp path.
     * Each cell is [value, style]: 0 plain, 1 bold, 2 money, 3 bold money.
     *
     * @param  array<int, array<int, array{0: string|int|float, 1: int}>>  $rows
     * @param  array<int, int>  $widths
     */
    private function writeXlsx(array $rows, array $widths): string
    {
        $esc = fn (string $s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $col = fn (int $i) => chr(65 + $i);

        $sheetRows = '';
        foreach ($rows as $r => $cells) {
            $xml = '';
            foreach ($cells as $c => [$value, $style]) {
                $ref = $col($c).($r + 1);
                if (is_int($value) || is_float($value)) {
                    $xml .= '<c r="'.$ref.'" s="'.$style.'"><v>'.$value.'</v></c>';
                } elseif ($value !== '') {
                    $xml .= '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t>'.$esc($value).'</t></is></c>';
                } else {
                    $xml .= '<c r="'.$ref.'" s="'.$style.'"/>';
                }
            }
            $sheetRows .= '<row r="'.($r + 1).'">'.$xml.'</row>';
        }
        $cols = '';
        foreach ($widths as $i => $w) {
            $cols .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$w.'" customWidth="1"/>';
        }

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Products" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="164" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyNumberFormat="1"/></cellXfs></styleSheet>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>'.$cols.'</cols><sheetData>'.$sheetRows.'</sheetData></worksheet>',
        ];

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return $path;
    }

    private function saveGallery(Request $request, Product $product): void
    {
        $order = (int) $product->images()->max('sort_order');
        foreach ((array) $request->file('gallery', []) as $file) {
            $product->images()->create(['path' => $file->store('products', 'public'), 'sort_order' => ++$order]);
        }
    }

    private function validated(Request $request, bool $imageRequired): array
    {
        $data = $request->validate([
            'category_ids' => 'required|array|min:1',
            'category_ids.*' => 'integer|exists:categories,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'product_url' => 'nullable|url|max:2000',
            'mrp' => 'nullable|numeric|min:1',
            'price' => ['required', 'numeric', 'min:0', Rule::when($request->filled('mrp'), 'lte:mrp')],
            'status' => ['required', Rule::in(array_keys(Product::STATUSES))],
            'gallery' => 'nullable|array|max:10',
            'gallery.*' => 'image|max:5120',
            'image' => ($imageRequired ? 'required' : 'nullable').'|image|max:5120',
        ]);
        unset($data['gallery']);
        $data['is_today'] = $request->boolean('is_today');
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        } else {
            unset($data['image']);
        }

        return $data;
    }

    private function applyToday(array &$data, ?Product $product = null): void
    {
        if ($data['is_today']) {
            $data['today_at'] = ($product && $product->is_today && $product->today_at) ? $product->today_at : now();
        } else {
            $data['today_at'] = null;
        }
    }
}
