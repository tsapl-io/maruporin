<?php

namespace Lamipay {
    require_once "db.php";
    require_once "util.php";

    date_default_timezone_set("Asia/Tokyo");

    const TRANSACTION_REASON_BUY = "BUY";
    const TRANSACTION_REASON_CONFISCATION = "CONFISCATION";
    const STATUS_PENDING = "PENDING";
    const STATUS_ACCEPTED = "ACCEPTED";
    const STATUS_REJECTED = "REJECTED";

    class Account {
        static function get_column($column, $value, $param_type) {
            if (!isset($account)) {
                $account = new static;
            }

            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM accounts WHERE " . $column . " = :value AND is_deleted = 0");
            $query->bindValue(":value", $value, $param_type);
            $query->execute();
            if ($row = $query->fetch()) {
                $account->id = (int)$row["account_id"];
                $account->name = $row["name"];
                $account->currencies = $account->getCurrencies();
                $account->products = $account->getProducts();
                $account->inventory = $account->getInventory();
                $account->requests = $account->getRequests();
                $account->password_hash = $row["password"];
                $account->parent = $row["parent_id"] != null ? self::getById($row["parent_id"]) : null;
                $account->can_play_gacha = $row["can_play_gacha"];
                $account->gacha_limit_per_day = (int)$row["gacha_limit_per_day"];
                $account->prefecture = $account->parent != null ? $account->parent->prefecture : $row["prefecture"];
                $account->color = $row["color"];
                $account->created_at = $row["created_at"];
                return $account;
            } else {
                return null;
            }
        }

        public static function getById($id) {
            if (!is_numeric($id)) return null;
            return self::get_column("account_id", $id, \PDO::PARAM_INT);
        }
        public static function getByName($name) {
            return self::get_column("name", $name, \PDO::PARAM_STR);
        }
        public static function canUseName($name) {
            return self::get_column("name", $name, \PDO::PARAM_STR) == null;
        }

        public function canModify($account) {
            if ($account == null) return false;
            return $account->id == $this->id || ($account->parent != null && $account->parent->id == $this->id);
        }

        public function addCredential($is_permanent = false) {
            static $credential;
            if (!$credential) {
                $credential = new \Lamipay\Credential();
            }

            $token = str_replace(array("+", "/", "="), array("-", "_", ""), base64_encode(random_bytes(48)));

            $credential->token = $token;
            $credential->account = $this;

            $query = \Lamipay\DB\getConnection()->prepare("INSERT INTO credentials (token, account_id, created_at_ip, created_at, last_use_at, is_permanent) VALUES (:token, :account_id, :created_at_ip, now(), now(), :is_permanent)");
            $query->bindValue(":token", $token, \PDO::PARAM_STR);
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":created_at_ip", \Lamipay\Util\getClientIpAddress(), \PDO::PARAM_STR);
            $query->bindValue(":is_permanent", $is_permanent ? 1 : 0, \PDO::PARAM_INT);
            $query->execute();

            return $credential;
        }

        public function getCurrency($currency_id) {
            return \Lamipay\Currency::get($this, $currency_id);
        }
        public function getCurrencies() {
            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM currencies WHERE account_id = :account_id AND is_deleted = 0 ORDER BY created_at DESC;");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();
            $currencies = array();
            if ($rows = $query->fetchAll()) {
                foreach ($rows as $row) {
                    $currencies[] = clone $this->getCurrency($row["currency_id"]);
                }
            }
            return $currencies;
        }
        public function addCurrency($currency_name, $currency_unit) {
            $new_currency_id = \Lamipay\Util\getEmptyNumber("currencies", "currency_id");

            $query = \Lamipay\DB\getConnection()->prepare("INSERT INTO currencies (currency_id, account_id, name, unit, created_at) VALUES (:new_currency_id, :account_id, :name, :unit, now())");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":new_currency_id", $new_currency_id, \PDO::PARAM_INT);
            $query->bindValue(":name", $currency_name, \PDO::PARAM_STR);
            $query->bindValue(":unit", $currency_unit, \PDO::PARAM_STR);
            $query->execute();

            return $new_currency_id;
        }

        public function getProduct($product_id) {
            return \Lamipay\Product::get($this, $product_id);
        }
        public function getProducts() {
            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM products WHERE account_id = :account_id AND is_deleted = 0 ORDER BY created_at DESC;");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();
            $products = array();
            if ($rows = $query->fetchAll()) {
                foreach ($rows as $row) {
                    $products[] = clone $this->getProduct($row["product_id"]);
                }
            }
            return $products;
        }
        public function addProduct($currency_id, $name, $cost, $description = null, $is_auto_accept = 0) {
            $new_product_id = \Lamipay\Util\getEmptyNumber("products", "product_id");

            $query = \Lamipay\DB\getConnection()->prepare("INSERT INTO products (product_id, account_id, name, description, currency_id, is_auto_accept, created_at, cost) VALUES (:new_product_id, :account_id, :name, :description, :currency_id, :is_auto_accept, now(), :cost)");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":currency_id", $currency_id, \PDO::PARAM_INT);
            $query->bindValue(":new_product_id", $new_product_id, \PDO::PARAM_INT);
            $query->bindValue(":name", $name, \PDO::PARAM_STR);
            $query->bindValue(":cost", $cost, \PDO::PARAM_INT);
            $query->bindValue(":is_auto_accept", $is_auto_accept ? 1 : 0, \PDO::PARAM_INT);
            $query->bindValue(":description", $description != null ? $description : null, \PDO::PARAM_STR);
            $query->execute();
        }

        public function getInventory() {
            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM inventory WHERE account_id = :account_id AND amount > 0 AND is_deleted = 0");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();
            $inventory = array();
            if ($rows = $query->fetchAll()) {
                foreach ($rows as $row) {
                    $inventory[] = new \Lamipay\Item(clone \Lamipay\ItemData::get($this, $row["item_id"]), intval($row["amount"]));
                }
            }
            return $inventory;
        }
        public function getItemAmount($item_id) {
            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM inventory WHERE account_id = :account_id AND item_id = :item_id AND is_deleted = 0");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":item_id", $item_id, \PDO::PARAM_INT);
            $query->execute();
            if ($row = $query->fetch()) {
                return intval($row["amount"]);
            } else {
                return 0;
            }
        }
        public function addItem($item_id, $amount) {
            $now_amount = $this->getItemAmount($item_id);
            if ($now_amount == 0) {
                $query = \Lamipay\DB\getConnection()->prepare("INSERT INTO inventory (account_id, item_id, amount) VALUES (:account_id, :item_id, :amount)");
                $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
                $query->bindValue(":item_id", $item_id, \PDO::PARAM_INT);
                $query->bindValue(":amount", $amount, \PDO::PARAM_INT);
                $query->execute();
            } else {
                $query = \Lamipay\DB\getConnection()->prepare("UPDATE inventory SET amount = :amount WHERE account_id = :account_id AND item_id = :item_id");
                $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
                $query->bindValue(":item_id", $item_id, \PDO::PARAM_INT);
                $query->bindValue(":amount", $now_amount + $amount, \PDO::PARAM_INT);
                $query->execute();
            }
        }

        public function getRequest($request_id) {
            return \Lamipay\Request::get($this, $request_id);
        }
        public function getRequests($all = false) {
            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM requests WHERE account_id = :account_id" . ($all ? "" : " AND status = \"" . \Lamipay\STATUS_PENDING . "\"") . " ORDER BY requested_at DESC;");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();
            $requests = array();
            if ($rows = $query->fetchAll()) {
                foreach ($rows as $row) {
                    $requests[] = clone \Lamipay\Request::get($this, $row["request_id"]);
                }
            }
            return $requests;
        }
        public function createRequest($product_id) {
            $new_request_id = \Lamipay\Util\getEmptyNumber("requests", "request_id");

            $query = \Lamipay\DB\getConnection()->prepare("INSERT INTO requests (request_id, account_id, product_id, requested_at) VALUES (:new_request_id, :account_id, :product_id, now())");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":product_id", $product_id, \PDO::PARAM_INT);
            $query->bindValue(":new_request_id", $new_request_id, \PDO::PARAM_INT);
            $query->execute();

            return $new_request_id;
        }

        public function getChildren() {
            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM accounts WHERE parent_id = :id AND is_deleted = 0 ORDER BY created_at DESC;");
            $query->bindValue(":id", $this->id, \PDO::PARAM_INT);
            $query->execute();

            $children = [];
            if ($rows = $query->fetchAll()) {
                foreach ($rows as $row) {
                    $children[] = clone \Lamipay\Account::getById($row["account_id"]);
                }
            }
            return $children;
        }

        public static function create($name, $password, $parent_id) {
            $new_account_id = \Lamipay\Util\getEmptyNumber("accounts", "account_id");

            $query = \Lamipay\DB\getConnection()->prepare("INSERT INTO accounts (account_id, name, password, created_at, parent_id) VALUES (:account_id, :name, :password, now(), :parent_id)");
            $query->bindValue(":account_id", $new_account_id, \PDO::PARAM_INT);
            $query->bindValue(":name", $name, \PDO::PARAM_STR);
            $query->bindValue(":password", password_hash($password, PASSWORD_DEFAULT), \PDO::PARAM_STR);
            $query->bindValue(":parent_id", $parent_id, \PDO::PARAM_INT);
            $query->execute();

            $account = new static;
            $account->id = $new_account_id;
            return $account;
        }
        public function delete() {
            foreach ($this->getChildren() as $child) {
                $child->delete();
            }

            $query = \Lamipay\DB\getConnection()->prepare("UPDATE accounts SET is_deleted = 1 WHERE account_id = :account_id");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();

            $query = \Lamipay\DB\getConnection()->prepare("UPDATE currencies SET is_deleted = 1 WHERE account_id = :account_id");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();

            $query = \Lamipay\DB\getConnection()->prepare("UPDATE events SET is_deleted = 1 WHERE account_id = :account_id");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();

            $query = \Lamipay\DB\getConnection()->prepare("UPDATE inventory SET is_deleted = 1 WHERE account_id = :account_id");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();

            $query = \Lamipay\DB\getConnection()->prepare("UPDATE items SET is_deleted = 1 WHERE account_id = :account_id");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();

            $query = \Lamipay\DB\getConnection()->prepare("UPDATE products SET is_deleted = 1 WHERE account_id = :account_id");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();

            $query = \Lamipay\DB\getConnection()->prepare("UPDATE items SET is_deleted = 1 WHERE account_id = :account_id");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();

            $query = \Lamipay\DB\getConnection()->prepare("UPDATE credentials SET is_revoked = 1 WHERE account_id = :account_id");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();
        }

        public function is_buyable($currency, $cost) {
            $filtered_currencies = array_filter($this->currencies, function($c) use ($currency) {
                return $c->id == $currency;
            });
            if (count($filtered_currencies) == 0) {
                return false;
            }
            $currency = $filtered_currencies[array_key_first($filtered_currencies)];

            return $cost <= $currency->value;
        }
        public function transact_buy($product) {
            if (!$this->is_buyable($product->currency, $product->cost)) {
                return array("status" => 1);
            }

            $filtered_currencies = array_filter($this->currencies, function($currency) use ($product) {
                return $currency->id == $product->currency;
            });
            $currency = $filtered_currencies[array_key_first($filtered_currencies)];

            $transaction_id = str_replace("-", "", \Lamipay\Util\UuidV4Factory::generate());

            $query = \Lamipay\DB\getConnection()->prepare("INSERT INTO transactions (transaction_id, account_id, currency_id, value, reason, reason_detail, transacted_at, transacted_at_ip, transacted_by_token) VALUES (:transaction_id, :account_id, :currency_id, :point, :reason, :reason_detail, now(), :ip, :token)");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":currency_id", $currency->id, \PDO::PARAM_INT);
            $query->bindValue(":transaction_id", $transaction_id, \PDO::PARAM_STR);
            $query->bindValue(":point", -$product->cost, \PDO::PARAM_INT);
            $query->bindValue(":reason", \Lamipay\TRANSACTION_REASON_BUY, \PDO::PARAM_STR);
            $query->bindValue(":reason_detail", $product->name, \PDO::PARAM_STR);
            $query->bindValue(":ip", \Lamipay\Util\getClientIpAddress(), \PDO::PARAM_STR);
            $query->bindValue(":token", \Lamipay\Util\getBearerToken(), \PDO::PARAM_STR);
            if ($query->execute() == false) {
                return array("status" => 4);
            }

            $query = \Lamipay\DB\getConnection()->prepare("UPDATE currencies SET value = :new_value WHERE account_id = :account_id AND currency_id = :currency_id AND is_deleted = 0");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":currency_id", $currency->id, \PDO::PARAM_INT);
            $query->bindValue(":new_value", $currency->value - $product->cost, \PDO::PARAM_INT);
            if ($query->execute() == false) {
                $query = \Lamipay\DB\getConnection()->prepare("DELETE FROM transactions WHERE transaction_id = :transaction_id");
                $query->bindValue(":transaction_id", $transaction_id, \PDO::PARAM_STR);
                $query->execute();
                return array("status" => 4);
            }

            return array("status" => 0);
        }
        public function transact_confiscation($currency_id, $cost, $reason = null) {
            $filtered_currencies = array_filter($this->currencies, function($currency) use ($currency_id) {
                return $currency->id == $currency_id;
            });
            $currency = $filtered_currencies[array_key_first($filtered_currencies)];

            $transaction_id = str_replace("-", "", \Lamipay\Util\UuidV4Factory::generate());

            $query = \Lamipay\DB\getConnection()->prepare("INSERT INTO transactions (transaction_id, account_id, currency_id, value, reason, reason_detail, transacted_at, transacted_at_ip, transacted_by_token) VALUES (:transaction_id, :account_id, :currency_id, :point, :reason, :reason_detail, now(), :ip, :token)");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":currency_id", $currency->id, \PDO::PARAM_INT);
            $query->bindValue(":transaction_id", $transaction_id, \PDO::PARAM_STR);
            $query->bindValue(":point", $cost, \PDO::PARAM_INT);
            $query->bindValue(":reason", \Lamipay\TRANSACTION_REASON_CONFISCATION, \PDO::PARAM_STR);
            $query->bindValue(":reason_detail", $reason, \PDO::PARAM_STR);
            $query->bindValue(":ip", \Lamipay\Util\getClientIpAddress(), \PDO::PARAM_STR);
            $query->bindValue(":token", \Lamipay\Util\getBearerToken(), \PDO::PARAM_STR);
            if ($query->execute() == false) {
                return array("status" => 4);
            }

            $query = \Lamipay\DB\getConnection()->prepare("UPDATE currencies SET value = :new_value WHERE account_id = :account_id AND currency_id = :currency_id AND is_deleted = 0");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":currency_id", $currency->id, \PDO::PARAM_INT);
            $query->bindValue(":new_value", $currency->value + $cost, \PDO::PARAM_INT);
            if ($query->execute() == false) {
                $query = \Lamipay\DB\getConnection()->prepare("DELETE FROM transactions WHERE transaction_id = :transaction_id");
                $query->bindValue(":transaction_id", $transaction_id, \PDO::PARAM_STR);
                $query->execute();
                return array("status" => 4);
            }

            return array("status" => 0);
        }
        public function getTransactions($count = 100) {
            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM transactions WHERE account_id = :account_id ORDER BY transacted_at DESC LIMIT :count");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":count", $count, \PDO::PARAM_INT);
            $query->execute();
            $transactions = [];
            if ($rows = $query->fetchAll()) {
                foreach ($rows as $row) {
                    $transactions[] = new \Lamipay\Transaction($row["transaction_id"], $row["account_id"], $row["currency_id"], $row["value"], $row["reason"], $row["reason_detail"], $row["transacted_at"]);
                }
            }
            return $transactions;
        }

        public function getPrize($prize_id) {
            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM prizes WHERE account_id = :account_id AND prize_id = :prize_id AND is_deleted = 0");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":prize_id", $prize_id, \PDO::PARAM_INT);
            $query->execute();
            if ($row = $query->fetch()) {
                return new \Lamipay\Prize($row["prize_id"], $row["name"], $row["weight"]);
            }
            return null;
        }
        public function getPrizes() {
            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM prizes WHERE account_id = :account_id AND is_deleted = 0 ORDER BY created_at DESC;");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();
            $prizes = [];
            if ($rows = $query->fetchAll()) {
                foreach ($rows as $row) {
                    $prizes[] = new \Lamipay\Prize($row["prize_id"], $row["name"], $row["weight"]);
                }
            }
            return $prizes;
        }
        public function addPrize($name, $weight) {
            $new_prize_id = \Lamipay\Util\getEmptyNumber("prizes", "prize_id");

            $query = \Lamipay\DB\getConnection()->prepare("INSERT INTO prizes (prize_id, account_id, name, weight, created_at) VALUES (:prize_id, :account_id, :name, :weight, now())");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":prize_id", $new_prize_id, \PDO::PARAM_INT);
            $query->bindValue(":name", $name, \PDO::PARAM_STR);
            $query->bindValue(":weight", $weight, \PDO::PARAM_INT);
            $query->execute();

            return $new_prize_id;
        }

        public function canPlayGacha() {
            $query = \Lamipay\DB\getConnection()->prepare("SELECT count(*) AS count FROM gacha_history WHERE account_id = :account_id AND is_reset = 0 AND DATE(gacha_at) = DATE(NOW())");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();
            if ($row = $query->fetch()) {
                return array(
                    "today_count" => (int)$row[0],
                    "can_play" => $this->can_play_gacha && ($this->gacha_limit_per_day == 0 || (int)$row[0] < $this->gacha_limit_per_day) && count($this->getPrizes()) != 0
                );
            } else {
                return array(
                    "today_count" => 0,
                    "can_play" => $this->can_play_gacha
                );
            }
        }
        public function gacha() {
            $prizes = [];
            foreach ($this->getPrizes() as $prize) {
                for ($i = 0; $i < $prize->weight; $i++) $prizes[] = $prize->name;
            }
            $collected_prizes = $prizes[array_rand($prizes, 1)];
            $collected_prizes = is_array($collected_prizes) ? $collected_prizes : [$collected_prizes];

            $query = \Lamipay\DB\getConnection()->prepare("INSERT INTO gacha_history (account_id, gacha_at) VALUES (:account_id, now())");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();

            return $collected_prizes;
        }
        public function resetGachaHistory() {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE gacha_history SET is_reset = 1 WHERE account_id = :account_id AND DATE(gacha_at) = DATE(NOW())");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->execute();
        }

        public function change_name($name) {
            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM accounts WHERE name = :name");
            $query->bindValue(":name", $name, \PDO::PARAM_STR);
            $query->execute();
            if ($row = $query->fetch()) {
                return false;
            } else {
                $query = \Lamipay\DB\getConnection()->prepare("UPDATE accounts SET name = :name WHERE account_id = :account_id");
                $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
                $query->bindValue(":name", $name, \PDO::PARAM_STR);
                $query->execute();
                return true;
            }
        }
        public function change_password($password) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE accounts SET password = :password WHERE account_id = :account_id");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":password", password_hash($password, PASSWORD_DEFAULT), \PDO::PARAM_STR);
            $query->execute();
        }
        public function change_can_play_gacha($can_play_gacha) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE accounts SET can_play_gacha = :can_play_gacha WHERE account_id = :account_id");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":can_play_gacha", $can_play_gacha ? 1 : 0, \PDO::PARAM_INT);
            $query->execute();
        }
        public function change_gacha_limit_per_day($gacha_limit_per_day) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE accounts SET gacha_limit_per_day = :gacha_limit_per_day WHERE account_id = :account_id");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":gacha_limit_per_day", $gacha_limit_per_day, \PDO::PARAM_INT);
            $query->execute();
        }
        public function change_color($color) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE accounts SET color = :color WHERE account_id = :account_id");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":color", $color, \PDO::PARAM_STR);
            $query->execute();
        }
        public function change_prefecture($prefecture) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE accounts SET prefecture = :prefecture WHERE account_id = :account_id");
            $query->bindValue(":account_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":prefecture", $prefecture, \PDO::PARAM_STR);
            $query->execute();
        }

        public function verify_password($password) {
            return password_verify($password, $this->password_hash);
        }
        public function serialize() {
            if ($this->parent == null) {
                return array(
                    "id" => $this->id,
                    "name" => $this->name,
                    "created_at" => $this->created_at
                );
            } else {
                return array(
                    "id" => $this->id,
                    "name" => $this->name,
                    "created_at" => $this->created_at,
                    "can_play_gacha" => $this->can_play_gacha == 1,
                    "gacha_limit_per_day" => $this->gacha_limit_per_day,
                    "color" => $this->color,
                    "prefecture" => $this->prefecture,
                    "currencies" => array_map(function($currency) {
                        return $currency->serialize();
                    }, $this->currencies),
                    "products" => array_map(function($product) {
                        return $product->serialize();
                    }, $this->products),
                    "inventory" => array_map(function($item) {
                        return $item->serialize();
                    }, $this->inventory),
                    "requests" => array_map(function($request) {
                        return $request->serialize();
                    }, $this->requests),
                    "parent" => $this->parent->serialize()
                );
            }
        }
    }

    class Credential {
        public static function get($token) {
            static $credential;
            if (!$credential) {
                $credential = new static;
            }

            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM credentials WHERE token = :token AND is_revoked = 0");
            $query->bindValue(":token", $token, \PDO::PARAM_STR);
            $query->execute();
            if ($row = $query->fetch()) {
                $credential->token = $row["token"];
                $credential->is_permanent = $row["is_permanent"] == 1;
                $credential->account = \Lamipay\Account::getById($row["account_id"]);
            } else {
                return null;
            }

            $query = \Lamipay\DB\getConnection()->prepare("UPDATE credentials SET last_use_at = now() WHERE token = :token");
            $query->bindValue(":token", $token, \PDO::PARAM_STR);
            $query->execute();

            return $credential;
        }

        public function delete() {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE credentials SET is_revoked = 1 WHERE token = :token");
            $query->bindValue(":token", $this->token, \PDO::PARAM_STR);
            $query->execute();
        }
        public function serialize() {
            return array(
                "token" => $this->token,
                "is_permanent" => $this->is_permanent,
                "account" => $this->account->serialize()
            );
        }
    }

    class Currency {
        public static function get($account, $currency_id) {
            static $currency;
            if (!$currency) {
                $currency = new static;
            }

            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM currencies WHERE account_id = :account_id AND currency_id = :currency_id AND is_deleted = 0");
            $query->bindValue(":account_id", $account->id, \PDO::PARAM_INT);
            $query->bindValue(":currency_id", $currency_id, \PDO::PARAM_INT);
            $query->execute();
            if ($row = $query->fetch()) {
                $currency->account = $account;
                $currency->id = intval($row["currency_id"]);
                $currency->name = $row["name"];
                $currency->unit = $row["unit"];
                $currency->icon = $row["icon"];
                $currency->value = intval($row["value"]);
            } else {
                return null;
            }

            return $currency;
        }

        public function change_name($new_name) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE currencies SET name = :name WHERE account_id = :account_id AND currency_id = :currency_id");
            $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
            $query->bindValue(":currency_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":name", $new_name, \PDO::PARAM_STR);
            $query->execute();
        }
        public function change_unit($new_unit) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE currencies SET unit = :unit WHERE account_id = :account_id AND currency_id = :currency_id");
            $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
            $query->bindValue(":currency_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":unit", $new_unit, \PDO::PARAM_STR);
            $query->execute();
        }
        public function change_icon($new_icon) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE currencies SET icon = :icon WHERE account_id = :account_id AND currency_id = :currency_id");
            $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
            $query->bindValue(":currency_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":icon", $new_icon, \PDO::PARAM_STR);
            $query->execute();
        }
        public function delete() {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE currencies SET is_deleted = 1 WHERE account_id = :account_id AND currency_id = :currency_id");
            $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
            $query->bindValue(":currency_id", $this->id, \PDO::PARAM_INT);
            $query->execute();
        }

        public function serialize() {
            return array(
                "id" => $this->id,
                "name" => $this->name,
                "unit" => $this->unit,
                "icon" => $this->icon,
                "value" => $this->value
            );
        }
    }

    class Product {
        public static function get($account, $product_id) {
            static $product;
            if (!$product) {
                $product = new static;
            }

            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM products WHERE account_id = :account_id AND product_id = :product_id AND is_deleted = 0");
            $query->bindValue(":account_id", $account->id, \PDO::PARAM_INT);
            $query->bindValue(":product_id", $product_id, \PDO::PARAM_INT);
            $query->execute();
            if ($row = $query->fetch()) {
                $product->account = $account;
                $product->id = intval($row["product_id"]);
                $product->currency = intval($row["currency_id"]);
                $product->name = $row["name"];
                $product->description = $row["description"];
                $product->icon = $row["icon"];
                $product->cost = intval($row["cost"]);
                $product->canUseCoupon = $product->cost > 0 && $row["can_use_coupon"] == 1;
                $product->isAutoAccept = $row["is_auto_accept"] == 1;
            } else {
                return null;
            }

            return $product;
        }

        public function change_name($new_name) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE products SET name = :name WHERE account_id = :account_id AND product_id = :product_id");
            $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
            $query->bindValue(":product_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":name", $new_name, \PDO::PARAM_STR);
            $query->execute();
        }
        public function change_description($new_description) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE products SET description = :description WHERE account_id = :account_id AND product_id = :product_id");
            $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
            $query->bindValue(":product_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":description", $new_description, \PDO::PARAM_STR);
            $query->execute();
        }
        public function change_currency($new_currency) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE products SET currency_id = :currency_id WHERE account_id = :account_id AND product_id = :product_id");
            $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
            $query->bindValue(":product_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":currency_id", $new_currency, \PDO::PARAM_STR);
            $query->execute();
        }
        public function change_icon($new_icon) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE products SET icon = :icon WHERE account_id = :account_id AND product_id = :product_id");
            $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
            $query->bindValue(":product_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":icon", $new_icon, \PDO::PARAM_STR);
            $query->execute();
        }
        public function change_cost($new_cost) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE products SET cost = :cost WHERE account_id = :account_id AND product_id = :product_id");
            $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
            $query->bindValue(":product_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":cost", $new_cost, \PDO::PARAM_STR);
            $query->execute();
        }
        public function change_can_use_coupon($can_use) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE products SET can_use_coupon = :can_use_coupon WHERE account_id = :account_id AND product_id = :product_id");
            $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
            $query->bindValue(":product_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":can_use_coupon", $can_use, \PDO::PARAM_BOOL);
            $query->execute();
        }
        public function change_is_auto_accept($is_auto_accept) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE products SET is_auto_accept = :is_auto_accept WHERE account_id = :account_id AND product_id = :product_id");
            $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
            $query->bindValue(":product_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":is_auto_accept", $is_auto_accept, \PDO::PARAM_BOOL);
            $query->execute();
        }
        public function delete() {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE products SET is_deleted = 1 WHERE account_id = :account_id AND product_id = :product_id");
            $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
            $query->bindValue(":product_id", $this->id, \PDO::PARAM_INT);
            $query->execute();
        }

        public function serialize() {
            return array(
                "id" => $this->id,
                "currency" => $this->currency,
                "name" => $this->name,
                "description" => $this->description,
                "icon" => $this->icon,
                "cost" => $this->cost,
                "canUseCoupon" => $this->canUseCoupon,
                "isAutoAccept" => $this->isAutoAccept
            );
        }
    }

    class Request {
        public static function get($account, $request_id) {
            static $request;
            if (!$request) {
                $request = new static;
            }

            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM requests WHERE account_id = :account_id AND request_id = :request_id");
            $query->bindValue(":account_id", $account->id, \PDO::PARAM_INT);
            $query->bindValue(":request_id", $request_id, \PDO::PARAM_INT);
            $query->execute();
            if ($row = $query->fetch()) {
                $request->account = $account;
                $request->id = intval($row["request_id"]);
                $request->product = clone \Lamipay\Product::get($account, $row["product_id"]);
                $request->status = $row["status"];
                $request->requested_at = $row["requested_at"];
                $request->fulfilled_at = $row["fulfilled_at"];
            } else {
                return null;
            }

            return $request;
        }

        function change_status($status) {
            if ($this->status == \Lamipay\STATUS_PENDING) {
                $query = \Lamipay\DB\getConnection()->prepare("UPDATE requests SET status = :status, fulfilled_at = now() WHERE account_id = :account_id AND request_id = :request_id");
                $query->bindValue(":status", $status, \PDO::PARAM_STR);
                $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
                $query->bindValue(":request_id", $this->id, \PDO::PARAM_INT);
                $query->execute();

                if ($status == \Lamipay\STATUS_ACCEPTED) {
                    $this->account->transact_buy($this->product);
                }

                return true;
            } else {
                return false;
            }
        }
        public function accept() {
            return $this->change_status(\Lamipay\STATUS_ACCEPTED);
        }
        public function reject() {
            return $this->change_status(\Lamipay\STATUS_REJECTED);
        }

        public function serialize() {
            return array(
                "id" => $this->id,
                "product" => $this->product->id,
                "status" => $this->status,
                "requested_at" => $this->requested_at,
                "fulfilled_at" => $this->fulfilled_at
            );
        }
    }

    class ItemData {
        public static function get($account, $item_id) {
            static $item_data;
            if (!$item_data) {
                $item_data = new static;
            }

            $query = \Lamipay\DB\getConnection()->prepare("SELECT * FROM items WHERE account_id = :account_id AND item_id = :item_id AND is_deleted = 0");
            $query->bindValue(":account_id", $account->id, \PDO::PARAM_INT);
            $query->bindValue(":item_id", $item_id, \PDO::PARAM_INT);
            $query->execute();
            if ($row = $query->fetch()) {
                $item_data->account = $account;
                $item_data->id = intval($row["item_id"]);
                $item_data->name = $row["name"];
                $item_data->description = $row["description"];
                $item_data->thumbnail = $row["thumbnail"];
                $item_data->image = $row["image"];
                $item_data->rank = intval($row["rank"]);
                $item_data->discount_rate = intval($row["discount_rate"]);
                $item_data->discount_point = intval($row["discount_point"]);
                $item_data->sell_price = intval($row["sell_price"]);
                $item_data->summonable_by_gacha = $row["summonable_by_gacha"] == 1;
            } else {
                return null;
            }

            return $item_data;
        }

        public function delete() {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE items SET is_deleted = 1 WHERE account_id = :account_id AND item_id = :item_id");
            $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
            $query->bindValue(":item_id", $this->id, \PDO::PARAM_INT);
            $query->execute();

            $query = \Lamipay\DB\getConnection()->prepare("UPDATE inventory SET is_deleted = 1 WHERE account_id = :account_id AND item_id = :item_id");
            $query->bindValue(":account_id", $this->account->id, \PDO::PARAM_INT);
            $query->bindValue(":item_id", $this->id, \PDO::PARAM_INT);
            $query->execute();
        }

        public function serialize() {
            return array(
                "id" => $this->id,
                "name" => $this->name,
                "thumbnail" => $this->thumbnail,
                "image" => $this->image,
                "rank" => $this->rank,
                "discount_rate" => $this->discount_rate,
                "discount_point" => $this->discount_point,
                "sell_price" => $this->sell_price,
                "summonable_by_gacha" => $this->summonable_by_gacha
            );
        }
    }

    class Item {
        public function __construct($item_data, $amount) {
            $this->data = $item_data;
            $this->amount = $amount;
        }

        public function serialize() {
            return $this->data->serialize() + array(
                "amount" => $this->amount
            );
        }
    }

    class AccessHistory {

        public static function add($credential = null) {
            $query = \Lamipay\DB\getConnection()->prepare("INSERT INTO access_history (endpoint_path, endpoint_method, credential, ip, client, accessed_at) VALUES (:endpoint_path, :endpoint_method, :credential, :ip, :client, now())");
            if ($credential == null) {
                $query->bindValue(":credential", null, \PDO::PARAM_STR);
            } else {
                $query->bindValue(":credential", $credential->token, \PDO::PARAM_STR);
            }
            $query->bindValue(":endpoint_path", $_SERVER["REQUEST_URI"], \PDO::PARAM_STR);
            $query->bindValue(":endpoint_method", $_SERVER["REQUEST_METHOD"], \PDO::PARAM_STR);
            $query->bindValue(":ip", \Lamipay\Util\getClientIpAddress(), \PDO::PARAM_STR);
            $client = "UNKNOWN";
            if (getallheaders()["X-Lamipay-Client"] == "Session-Proxy") {
                $client = "LSM";
            } else if (getallheaders()["X-Lamipay-Client"] == "Lamipay-App") {
                $client = "APP";
            } else if (getallheaders()["X-Lamipay-Client"] == "Lamipay-WebApp") {
                $client = "WAP";
            }
            $query->bindValue(":client", $client, \PDO::PARAM_STR);
            $query->execute();
        }

    }

    class Transaction {
        public function __construct($id, $account_id, $currency_id, $value, $reason, $reason_detail, $transacted_at) {
            $this->id = $id;
            $this->account_id = $account_id;
            $this->currency = $currency_id;
            $this->value = $value;
            $this->reason = $reason;
            $this->reason_detail = $reason_detail;
            $this->transacted_at = $transacted_at;
        }

        public function serialize() {
            return array(
                "id" => $this->id,
                "currency" => $this->currency,
                "value" => $this->value,
                "reason" => $this->reason,
                "reason_detail" => $this->reason_detail,
                "transacted_at" => $this->transacted_at
            );
        }
    }

    class Prize {
        public function __construct($id, $name, $weight) {
            $this->id = $id;
            $this->name = $name;
            $this->weight = $weight;
        }

        public function change_name($name) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE prizes SET name = :name WHERE prize_id = :prize_id");
            $query->bindValue(":prize_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":name", $name, \PDO::PARAM_STR);
            $query->execute();
        }
        public function change_weight($weight) {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE prizes SET weight = :weight WHERE prize_id = :prize_id");
            $query->bindValue(":prize_id", $this->id, \PDO::PARAM_INT);
            $query->bindValue(":weight", $weight, \PDO::PARAM_INT);
            $query->execute();
        }

        public function delete() {
            $query = \Lamipay\DB\getConnection()->prepare("UPDATE prizes SET is_deleted = 1 WHERE prize_id = :prize_id");
            $query->bindValue(":prize_id", $this->id, \PDO::PARAM_INT);
            $query->execute();
        }

        public function serialize() {
            return array(
                "id" => $this->id,
                "name" => $this->name,
                "weight" => $this->weight
            );
        }
    }
}
?>
