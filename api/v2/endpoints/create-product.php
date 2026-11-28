<?php
// English description: Creates marketplace products with money and point prices through the v2 API.
// +------------------------------------------------------------------------+
// | @author Deen Doughouz (DoughouzForest)
// | @author_url 1: http://www.hisotechgroup.com
// | @author_url 2: http://codecanyon.net/user/doughouzforest
// | @author_email: wowondersocial@gmail.com   
// +------------------------------------------------------------------------+
// | WoWonder - The Ultimate Social Networking Platform
// | Copyright (c) 2018 WoWonder. All rights reserved.
// +------------------------------------------------------------------------+
$response_data = array(
    'api_status' => 400
);

$required_fields = array(
    'product_title',
    'product_category',
    'product_description',
    'product_price',
    'product_location'
);

foreach ($required_fields as $key => $value) {
    if (empty($_POST[$value]) && empty($error_code)) {
        $error_code    = 3;
        $error_message = $value . ' (POST) is missing';
    }
}

if (empty($_FILES['images']['name'])) {
    $error_code    = 3;
    $error_message = 'images (STREAM FILE) is missing';
}


if (empty($error_code)) {
    $product_title       = Wo_Secure($_POST['product_title']);
    $product_category    = Wo_Secure($_POST['product_category']);
    $product_description = Wo_Secure($_POST['product_description']);
    $product_location    = Wo_Secure($_POST['product_location']);
    $product_price       = Wo_Secure($_POST['product_price']);
    $product_point       = isset($_POST['product_point']) ? trim((string) $_POST['product_point']) : '0';
    $lat       = (isset($_POST['lat']) && is_numeric($_POST['lat'])) ? Wo_Secure($_POST['lat']) : 0;
    $lng       = (isset($_POST['lng']) && is_numeric($_POST['lng'])) ? Wo_Secure($_POST['lng']) : 0;
    $product_type        = (!empty($_POST['product_type'])) ? 1 : 0;

    if (is_numeric($product_price) && (float) $product_price <= 0) {
        $error_code    = 4;
        $error_message = 'Please choose a price for your product';
    } else if (!is_numeric($product_price)) {
        $error_code    = 5;
        $error_message = 'Please choose a correct value for your price';
    }

    if (empty($error_code) && (!preg_match('/^\d+$/', $product_point) || (float) $product_point > PHP_INT_MAX)) {
        $error_code    = 8;
        $error_message = 'Please choose a correct non-negative integer value for your point price';
    }
    
    if (isset($_FILES['images']['name'])) {
        $allowed = array(
            'gif',
            'png',
            'jpg',
            'jpeg'
        );
        for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
            $new_string = pathinfo($_FILES['images']['name'][$i]);
            if (!in_array(strtolower($new_string['extension']), $allowed)) {
                $error_code    = 6;
                $error_message = 'Image format is not supported, (jpg, png, gif, jpeg) are supported';
            }
        }
    }

    $currency = null;
    if (empty($error_code)) {
        $input_currency = isset($_POST['currency']) ? trim((string) $_POST['currency']) : '';

        if ($input_currency !== '') {
            foreach ($wo['currencies'] as $key => $currency_data) {
                $currency_code = isset($currency_data['text']) ? trim((string) $currency_data['text']) : '';
                $currency_symbol = isset($currency_data['symbol']) ? trim((string) $currency_data['symbol']) : '';

                if (
                    (string) $key === $input_currency
                    || ($currency_code !== '' && strcasecmp($currency_code, $input_currency) === 0)
                    || ($currency_symbol !== '' && $currency_symbol === $input_currency)
                ) {
                    $currency = $key;
                    break;
                }
            }
        }

        if ($currency === null) {
            $error_code    = 7;
            $error_message = 'Please choose a valid currency for your product';
        }
    }

    if (empty($error_code)) {
        $page_id = 0;
        if (!empty($_POST['page_id'])) {
            if (!is_numeric($_POST['page_id']) || (int) $_POST['page_id'] < 1) {
                $error_code = 9;
                $error_message = 'Please choose a valid page';
            } else {
                $requested_page_id = (int) $_POST['page_id'];
                $page_data = Wo_PageData($requested_page_id);
                if (empty($page_data['page_id']) || Wo_IsPageOnwer($requested_page_id) !== true) {
                    $error_code = 10;
                    $error_message = 'You are not allowed to publish products as this page';
                } else {
                    $page_id = Wo_Secure($requested_page_id);
                }
            }
        }
    }

    if (empty($error_code)) {
        $sub_category = '';
        if (!empty($_POST['product_sub_category']) && !empty($wo['products_sub_categories'][$_POST['product_category']])) {
            foreach ($wo['products_sub_categories'][$_POST['product_category']] as $key => $value) {
                if ($value['id'] == $_POST['product_sub_category']) {
                    $sub_category = $value['id'];
                }
            }
        }
        $units = 0;
        if (!empty($_POST['units']) && is_numeric($_POST['units']) && $_POST['units'] > 0) {
            $units = Wo_Secure($_POST['units']);
        }
        $product_data = array(
            'user_id' => $wo['user']['user_id'],
            'name' => $product_title,
            'category' => $product_category,
            'sub_category' => $sub_category,
            'description' => $product_description,
            'time' => time(),
            'price' => $product_price,
            'point' => Wo_Secure($product_point),
            'type' => $product_type,
            'location' => $product_location,
            'active' => 1,
            'currency' => Wo_Secure($currency),
            'lat' => $lat ,
            'lng' => $lng,
            'units' => $units,
            'page_id' => $page_id,
        );
        $fields = Wo_GetCustomFields('product'); 
        if (!empty($fields)) {
            foreach ($fields as $key => $field) {
                if ($field['required'] == 'on' && empty($_POST['fid_'.$field['id']])) {
                    $response_data       = array(
                        'api_status'     => '404',
                        'errors'         => array(
                            'error_id'   => 7,
                            'error_text' => 'please check details required field'
                        )
                    );
                    echo json_encode($response_data, JSON_PRETTY_PRINT);
                    exit();
                }
                elseif (!empty($_POST['fid_'.$field['id']])) {
                    $product_data['fid_'.$field['id']] = Wo_Secure($_POST['fid_'.$field['id']]);
                }
            }
        }

        $last_id      = Wo_RegisterProduct($product_data);
        if ($last_id && is_numeric($last_id)) {
            $post_data = array(
                'user_id' => Wo_Secure($wo['user']['user_id']),
                'product_id' => Wo_Secure($last_id),
                'postPrivacy' => 0,
                'time' => time(),
                'page_id' => $page_id
            );
            $post_id   = Wo_RegisterPost($post_data);
            if (count($_FILES['images']) > 0 && !empty($post_id) && $post_id > 0) {

                for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
                    $fileInfo = array(
                        'file' => $_FILES["images"]["tmp_name"][$i],
                        'name' => $_FILES['images']['name'][$i],
                        'size' => $_FILES["images"]["size"][$i],
                        'type' => $_FILES["images"]["type"][$i],
                        'types' => 'jpg,png,jpeg,gif'
                    );
                    $file     = Wo_ShareFile($fileInfo, 1);
                    if (!empty($file)) {
                        $media_album = Wo_RegisterProductMedia($last_id, $file['filename']);
                    }
                }
                // $fileInfo = array(
                //     'file' => $_FILES["images"]["tmp_name"],
                //     'name' => $_FILES['images']['name'],
                //     'size' => $_FILES["images"]["size"],
                //     'type' => $_FILES["images"]["type"],
                //     'types' => 'jpg,png,jpeg,gif'
                // );
                // $file     = Wo_ShareFile($fileInfo, 1);
                // if (!empty($file)) {
                //     $media_album = Wo_RegisterProductMedia($last_id, $file['filename']);
                // }
            }
            $response_data = array(
                'api_status' => 200,
                'product_id' => $last_id,
                'product_post_id' => $post_id
            );
        }
    }
}
