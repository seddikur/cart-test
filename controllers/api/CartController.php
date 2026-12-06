<?php

declare(strict_types=1);

namespace app\controllers\api;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use app\core\promo\PromoException;
use app\core\cart\InvalidCartException;

/**
 * API расчёта корзины: POST /api/cart/calculate
 */
class CartController extends Controller
{
    public $enableCsrfValidation = false;

    /**
     * Принимает JSON-корзину, возвращает расчёт или ошибку 400/422.
     *
     * @return array<string, mixed>
     */
    public function actionCalculate(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $body = Yii::$app->request->getBodyParams();

        try {
            $promo = $body['promoCode'] ?? null;
            $result = Yii::$app->cartCalculator->calculate(
                items: $body['items'] ?? [],
                isRegistered: filter_var($body['isRegistered'] ?? false, FILTER_VALIDATE_BOOLEAN),
                promoCode: is_string($promo) && $promo !== '' ? $promo : null,
                deliveryType: is_string($body['deliveryType'] ?? null)
                    ? $body['deliveryType']
                    : 'standard',
            );

            return $result->toArray();
        } catch (PromoException $e) {
            Yii::$app->response->statusCode = 422;

            return ['error' => $e->getMessage()];
        } catch (InvalidCartException $e) {
            Yii::$app->response->statusCode = 400;

            return ['error' => $e->getMessage()];
        } catch (\InvalidArgumentException $e) {
            Yii::$app->response->statusCode = 400;

            return ['error' => $e->getMessage()];
        }
    }
}
