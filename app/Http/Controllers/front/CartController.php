<?php
namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CartController extends Controller
{
    public function index()
    {
        $cartItems = Cart::with('product')
            ->where('user_id', Auth::id())
            ->get();

        return view('front.cart', compact('cartItems'));
    }

    public function add(Request $request, $productId)
    {
        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $quantity = (int) ($validated['quantity'] ?? 1);
        $product = Product::findOrFail($productId);
        $availableStock = (int) $product->stock;

        if ($availableStock <= 0) {
            Log::warning('cart.insufficient_stock', [
                'user_id' => Auth::id(),
                'product_id' => $product->id,
                'requested_quantity' => $quantity,
                'available_stock' => $availableStock,
            ]);

            return back()
                ->withErrors(['quantity' => 'This piece is currently out of stock.'])
                ->with('error', 'This piece is currently out of stock.');
        }

        $cart = Cart::where('user_id', Auth::id())
            ->where('product_id', $productId)
            ->first();

        $targetQuantity = ($cart?->quantity ?? 0) + $quantity;
        if ($targetQuantity > $availableStock) {
            Log::warning('cart.insufficient_stock', [
                'user_id' => Auth::id(),
                'product_id' => $product->id,
                'requested_quantity' => $targetQuantity,
                'available_stock' => $availableStock,
            ]);

            $message = "Only {$availableStock} unit(s) available in stock.";

            return back()
                ->withErrors(['quantity' => $message])
                ->with('error', $message);
        }

        if ($cart) {
            $cart->quantity = $targetQuantity;
            $cart->price = $product->effective_price;
            $cart->save();
        } else {
            Cart::create([
                'user_id' => Auth::id(),
                'product_id' => $productId,
                'quantity' => $quantity,
                'price' => $product->effective_price,
            ]);
        }

        return redirect()->route('cart.index')
            ->with('success', $product->title.' added to your bag.');
    }

    public function update(Request $request, Cart $cart)
    {
        if ($cart->user_id !== Auth::id()) {
            Log::warning('cart.unauthorized_update', [
                'user_id' => Auth::id(),
                'cart_id' => $cart->id,
            ]);
            abort(403);
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $product = $cart->product;
        $availableStock = (int) ($product?->stock ?? 0);
        $requestedQuantity = (int) $validated['quantity'];

        if ($requestedQuantity > $availableStock) {
            Log::warning('cart.insufficient_stock', [
                'user_id' => Auth::id(),
                'product_id' => $cart->product_id,
                'requested_quantity' => $requestedQuantity,
                'available_stock' => $availableStock,
            ]);

            $message = "Only {$availableStock} unit(s) available in stock.";

            return back()
                ->withErrors(['quantity' => $message])
                ->with('error', $message);
        }

        $cart->quantity = $requestedQuantity;
        if ($product) {
            $cart->price = $product->effective_price;
        }
        $cart->save();

        return back()->with('success', 'Bag quantity updated.');
    }

    public function remove($id)
    {
        $cart = Cart::findOrFail($id);

        if ($cart->user_id !== Auth::id()) {
            Log::warning('cart.unauthorized_remove', [
                'user_id' => Auth::id(),
                'cart_id' => $cart->id,
            ]);
            abort(403);
        }

        $cart->delete();

        return back()->with('success', 'Item removed from your bag.');
    }
}
