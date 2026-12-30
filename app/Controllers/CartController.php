<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\UserAuth;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShopMetrics;
use App\Services\PaymentProofService;
use App\Support\OrderDelivery;
use RuntimeException;
use Throwable;

final class CartController extends Controller
{
    public function index(): void
    {
        [$items, $total] = $this->cartItemsAndTotal();
        $orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
        $currentUser = UserAuth::user();
        $paymentOrder = $currentUser !== null ? Order::paymentForUser($orderId, (int) $currentUser['id']) : null;

        $this->view('cart/index', [
            'pageTitle' => 'Sepetim | BSC Elektronik',
            'items' => $items,
            'total' => $total,
            'paymentOrder' => $paymentOrder,
            'paymentConfig' => $this->config['payment'] ?? [],
            'loggedUser' => $currentUser,
        ]);
    }

    public function add(): void
    {
        $productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
        $quantity = isset($_POST['quantity']) ? max(1, (int) $_POST['quantity']) : 1;

        $product = $productId > 0 ? Product::find($productId) : null;
        if ($product !== null && (int) ($product['stock'] ?? 0) > 0 && (float) ($product['price'] ?? 0) > 0) {
            $previous = (int) ($_SESSION['cart'][$productId] ?? 0);
            $_SESSION['cart'][$productId] = min($previous + $quantity, (int) $product['stock']);
            if ($_SESSION['cart'][$productId] > $previous) {
                ShopMetrics::record('add_to_cart', $productId);
            }
        } elseif ($product !== null) {
            $this->flash('danger', 'Bu ürün geçerli fiyat ve stok bilgisi olmadan sepete eklenemez.');
        }

        $this->redirect('cart');
    }

    public function update(): void
    {
        $productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
        $quantity = isset($_POST['quantity']) ? (int) $_POST['quantity'] : 1;

        if ($productId > 0 && isset($_SESSION['cart'][$productId])) {
            $product = Product::find($productId);
            if ($product === null || (int) ($product['stock'] ?? 0) <= 0 || (float) ($product['price'] ?? 0) <= 0) {
                unset($_SESSION['cart'][$productId]);
                $this->redirect('cart');
            }

            if ($quantity <= 0) {
                unset($_SESSION['cart'][$productId]);
            } else {
                $previous = (int) $_SESSION['cart'][$productId];
                $_SESSION['cart'][$productId] = min($quantity, (int) $product['stock']);
                if ($_SESSION['cart'][$productId] > $previous) {
                    ShopMetrics::record('add_to_cart', $productId);
                }
            }
        }

        $this->redirect('cart');
    }

    public function remove(): void
    {
        $productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;

        if ($productId > 0) {
            unset($_SESSION['cart'][$productId]);
        }

        $this->redirect('cart');
    }

    public function checkout(): void
    {
        $currentUser = UserAuth::user();
        if ($currentUser === null) {
            $this->flash('danger', 'Sipariş verebilmek için giriş yapmalısınız.');
            $this->redirect('cart');
        }

        $customerName = trim((string) $currentUser['full_name']);
        $customerEmail = trim((string) $currentUser['email']);
        if ($customerName === '' || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            $this->flash('danger', 'Hesabınızdaki ad soyad ve e-posta bilgilerini kontrol edin.');
            $this->redirect('cart');
        }

        [$items, $total] = $this->cartItemsAndTotal();
        if ($items === []) {
            $this->flash('danger', 'Sepet boş olduğu için sipariş oluşturulamadı.');
            $this->redirect('cart');
        }

        $delivery = new OrderDelivery($_POST['delivery_phone'] ?? null, $_POST['delivery_address'] ?? null);
        if ($delivery->errors) {
            // Return the form directly. Personal details stay out of redirects and session flash data.
            http_response_code(422);
            $this->view('cart/index', [
                'pageTitle' => 'Teslimat bilgilerinizi kontrol edin | BSC Elektronik',
                'metaRobots' => 'noindex,nofollow',
                'items' => $items,
                'total' => $total,
                'loggedUser' => $currentUser,
                'delivery' => $delivery,
            ]);
            return;
        }

        try {
            $orderId = Order::create(
                $customerName,
                $customerEmail,
                (int) $currentUser['id'],
                $items,
                $total,
                $delivery
            );
        } catch (Throwable) {
            $this->flash('danger', 'Sipariş kaydedilemedi. Lütfen sepetinizi kontrol edip tekrar deneyin.');
            $this->redirect('cart');
        }
        foreach ($items as $item) {
            ShopMetrics::record('begin_checkout', (int) $item['product']['id']);
        }
        unset($_SESSION['cart']);

        $this->flash('success', 'Sipariş oluşturuldu. Ödeme yapıp dekont bildirimi gönderebilirsiniz. Sipariş No: #' . $orderId);
        $this->redirect('cart&order_id=' . $orderId);
    }

    public function paymentNotify(): void
    {
        try {
            $orderId = isset($_POST['order_id']) ? (int) $_POST['order_id'] : 0;
            $customerName = trim((string) ($_POST['customer_name'] ?? ''));
            $note = trim((string) ($_POST['payment_note'] ?? ''));

            if ($orderId <= 0) {
                throw new RuntimeException('Geçerli sipariş numarası gereklidir.');
            }
            if ($customerName === '') {
                throw new RuntimeException('Ad Soyad alanı zorunludur.');
            }

            $currentUserId = UserAuth::id();
            if ($currentUserId === null) {
                throw new RuntimeException('Ödeme bildirimi için giriş yapmalısınız.');
            }
            $order = Order::paymentForUser($orderId, $currentUserId);
            if ($order === null) {
                throw new RuntimeException('Bu sipariş için işlem yetkiniz yok.');
            }

            if (!in_array($order['status'], ['pending_payment', 'payment_rejected'], true)) {
                throw new RuntimeException('Bu sipariş yeni bir ödeme bildirimi beklemiyor.');
            }

            $proofPath = null;
            if (isset($_FILES['payment_proof']) && (int) ($_FILES['payment_proof']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $proofPath = (new PaymentProofService())->storeUploadedProof($_FILES['payment_proof']);
            }

            Order::markPaymentNotified($orderId, $currentUserId, $customerName, $proofPath, $note);
            $this->flash('success', 'Ödeme bildiriminiz alındı. Kısa sürede kontrol edilip onaylanacaktır.');
        } catch (Throwable $e) {
            $this->flash('danger', $e->getMessage());
        }

        $this->redirect('cart&order_id=' . (int) ($_POST['order_id'] ?? 0));
    }

    private function cartItemsAndTotal(): array
    {
        $cart = $_SESSION['cart'] ?? [];
        $items = [];
        $total = 0.0;

        foreach ($cart as $productId => $quantity) {
            $product = Product::find((int) $productId);
            if ($product === null || (int) ($product['stock'] ?? 0) <= 0 || (float) ($product['price'] ?? 0) <= 0) {
                unset($_SESSION['cart'][$productId]);
                continue;
            }

            $quantity = max(1, min((int) $quantity, (int) $product['stock']));
            $_SESSION['cart'][$productId] = $quantity;
            $lineTotal = (float) $product['price'] * $quantity;
            $total += $lineTotal;

            $items[] = [
                'product' => $product,
                'quantity' => $quantity,
                'lineTotal' => $lineTotal,
            ];
        }

        return [$items, $total];
    }
}
