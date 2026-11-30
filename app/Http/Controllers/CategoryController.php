<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Subcategory;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
class CategoryController extends Controller
{
    
    public function index()
    {
        // $userId = Auth::id();
      $category = Category::get();
      return  view("admin_panel.category.index",compact('category'));


    }

    public function store(Request $request)
    {
        // Validation
        $validator = Validator::make($request->all(), [
            'name' => 'required|unique:categories,name,' . $request->edit_id . ',id',
        ]);

        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'error'   => $validator->errors()->first(),
                    'errors'  => $validator->errors(),
                    'message' => $validator->errors()->first()
                ], 422);
            }

            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('catagory_swal_error', $validator->errors()->first());
        }

        /**
         * UPDATE CATEGORY
         */
        if ($request->filled('edit_id')) {
            $category = Category::findOrFail($request->edit_id);
            $category->name = $request->name;
            $category->save();

            return response()->json([
                'status'  => 'success',
                'success' => 'Category Updated Successfully',
                'message' => 'Category Updated Successfully',
                'reload'  => true
            ]);
        }

        /**
         * CREATE CATEGORY
         */
        $category = new Category();
        $category->name = $request->name;
        $category->save();

        /**
         * IF REQUEST FROM PRODUCT PAGE
         */
        if ($request->page === 'product_page') {
            return response()->json([
                'status'  => 'success',
                'success' => true,
                'id'      => $category->id,
                'name'    => $category->name,
                'message' => 'Category Created Successfully'
            ]);
        }

        /**
         * NORMAL FLOW
         */
        return response()->json([
            'status'   => 'success',
            'success'  => 'Category Created Successfully',
            'message'  => 'Category Created Successfully',
            'reload'   => true,
            'redirect' => route('Category.home')
        ]);
    }

    public function delete($id)
    {
        $category = Category::find($id);
        if (!$category) {
            $msg = [
                'status'  => 'error',
                'error'   => 'Category Not Found',
                'message' => 'Category Not Found'
            ];
            if (!request()->ajax() && !request()->wantsJson()) {
                return redirect()->route('Category.home')->with('error', 'Category Not Found');
            }
            return response()->json($msg, 404);
        }

        // Check if any product is assigned to this category directly
        $productCount = Product::where('category_id', $id)->count();
        if ($productCount > 0) {
            $msg = [
                'status'  => 'error',
                'error'   => "Cannot delete category '{$category->name}' because {$productCount} product(s) are assigned to it. Please reassign or delete the products first.",
                'message' => "Cannot delete category '{$category->name}' because {$productCount} product(s) are assigned to it. Please reassign or delete the products first."
            ];
            if (!request()->ajax() && !request()->wantsJson()) {
                return redirect()->route('Category.home')->with('error', $msg['message']);
            }
            return response()->json($msg, 422);
        }

        // Check if any subcategory under this category is assigned to products
        $subcatIds = Subcategory::where('category_id', $id)->pluck('id');
        if ($subcatIds->isNotEmpty()) {
            $subcatProductCount = Product::whereIn('sub_category_id', $subcatIds)->count();
            if ($subcatProductCount > 0) {
                $msg = [
                    'status'  => 'error',
                    'error'   => "Cannot delete category '{$category->name}' because its subcategories are assigned to {$subcatProductCount} product(s). Please reassign or delete the products first.",
                    'message' => "Cannot delete category '{$category->name}' because its subcategories are assigned to {$subcatProductCount} product(s). Please reassign or delete the products first."
                ];
                if (!request()->ajax() && !request()->wantsJson()) {
                    return redirect()->route('Category.home')->with('error', $msg['message']);
                }
                return response()->json($msg, 422);
            }
        }

        DB::beginTransaction();
        try {
            // Delete child subcategories
            Subcategory::where('category_id', $id)->delete();

            // Delete the category
            $category->delete();

            DB::commit();

            session()->flash('success', 'Category Deleted Successfully');

            $msg = [
                'status'  => 'success',
                'success' => 'Category Deleted Successfully',
                'message' => 'Category Deleted Successfully',
                'reload'  => route('Category.home'),
            ];
            if (!request()->ajax() && !request()->wantsJson()) {
                return redirect()->route('Category.home')->with('success', 'Category Deleted Successfully');
            }
            return response()->json($msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Category delete error: ' . $e->getMessage());
            $msg = [
                'status'  => 'error',
                'error'   => 'Failed to delete category: ' . $e->getMessage(),
                'message' => 'Failed to delete category: ' . $e->getMessage()
            ];
            if (!request()->ajax() && !request()->wantsJson()) {
                return redirect()->route('Category.home')->with('error', $msg['message']);
            }
            return response()->json($msg, 500);
        }
    }
   
     
}
