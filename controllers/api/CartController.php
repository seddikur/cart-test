<?php

declare(strict_types=1);

namespace app\controllers\api;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use app\core\promo\PromoException;
use app\core\cart\InvalidCartException;

class CartController extends Controller
{
    public $enableCsrfValidation = false;

    public function actionCalculate(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $body = Yii::$app->request->getBodyParams();

        try {
            $result = Yii::$app->cartCalculator->calculate(
                items: $body['items'] ?? [],
                isRegistered: (bool)($body['isRegistered'] ?? false),
                promoCode: $body['promoCode'] ?? null,
                deliveryType: $body['deliveryType'] ?? 'standard',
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
