<?php

require_once 'database.php';

class CurrencyConverter {
    private $conn;
    private $baseCurrency = 'IDR';
    
    public function __construct() {
        $this->conn = getDBConnection();
    }
    
    public function getExchangeRate($fromCurrency, $toCurrency = 'IDR', $date = null) {
        if ($date === null) {
            $date = date('Y-m-d');
        }
        
        if ($fromCurrency === $toCurrency) {
            return 1.0;
        }
        
        $sql = "SELECT nilai_kurs FROM kurs_mata_uang 
                WHERE id_mata_uang = (SELECT id FROM mata_uang WHERE kode_mata_uang = ?) 
                AND tanggal_kurs <= ? 
                ORDER BY tanggal_kurs DESC LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $fromCurrency, $date);
        $stmt->execute();
        $result = $stmt->get_result();
        $fromRate = $result->fetch_assoc()['nilai_kurs'] ?? 1;
        
        $sql = "SELECT nilai_kurs FROM kurs_mata_uang 
                WHERE id_mata_uang = (SELECT id FROM mata_uang WHERE kode_mata_uang = ?) 
                AND tanggal_kurs <= ? 
                ORDER BY tanggal_kurs DESC LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $toCurrency, $date);
        $stmt->execute();
        $result = $stmt->get_result();
        $toRate = $result->fetch_assoc()['nilai_kurs'] ?? 1;
        
        return $fromRate / $toRate;
    }
    
    public function convert($amount, $fromCurrency, $toCurrency = 'IDR', $date = null) {
        $rate = $this->getExchangeRate($fromCurrency, $toCurrency, $date);
        return $amount * $rate;
    }
    
    public function updateExchangeRates($apiKey = null) {
        
        $mockRates = [
            'USD' => 15000,
            'EUR' => 16500,
            'GBP' => 19000,
            'JPY' => 110,
            'CNY' => 2100,
            'SGD' => 11000,
            'MYR' => 3500,
            'THB' => 450,
            'AUD' => 9800,
            'CAD' => 11500
        ];
        
        foreach ($mockRates as $currency => $rate) {
            $this->saveExchangeRate($currency, $rate);
        }
        
        return true;
    }
   
    private function saveExchangeRate($currency, $rate) {
        $date = date('Y-m-d');
        
        $sql = "SELECT id FROM mata_uang WHERE kode_mata_uang = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $currency);
        $stmt->execute();
        $result = $stmt->get_result();
        $currencyId = $result->fetch_assoc()['id'] ?? null;
        
        if ($currencyId) {
            $sql = "SELECT id FROM kurs_mata_uang WHERE id_mata_uang = ? AND tanggal_kurs = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("is", $currencyId, $date);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            
            if ($existing) {
                $sql = "UPDATE kurs_mata_uang SET nilai_kurs = ?, updated_at = NOW() WHERE id = ?";
                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param("di", $rate, $existing['id']);
            } else {
                $sql = "INSERT INTO kurs_mata_uang (id_mata_uang, tanggal_kurs, nilai_kurs) VALUES (?, ?, ?)";
                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param("isd", $currencyId, $date, $rate);
            }
            $stmt->execute();
        }
    }
    
    public function getHistoricalRates($currency, $startDate, $endDate) {
        $sql = "SELECT km.tanggal_kurs, km.nilai_kurs, mu.kode_mata_uang
                FROM kurs_mata_uang km
                JOIN mata_uang mu ON km.id_mata_uang = mu.id
                WHERE mu.kode_mata_uang = ? AND km.tanggal_kurs BETWEEN ? AND ?
                ORDER BY km.tanggal_kurs";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sss", $currency, $startDate, $endDate);
        $stmt->execute();
        
        $rates = [];
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $rates[] = $row;
        }
        
        return $rates;
    }
    
    public function calculateExchangeDifference($amount, $fromCurrency, $toCurrency, $originalDate, $currentDate = null) {
        if ($currentDate === null) {
            $currentDate = date('Y-m-d');
        }
        
        $originalRate = $this->getExchangeRate($fromCurrency, $toCurrency, $originalDate);
        $currentRate = $this->getExchangeRate($fromCurrency, $toCurrency, $currentDate);
        
        $originalAmount = $amount * $originalRate;
        $currentAmount = $amount * $currentRate;
        
        return [
            'original_amount' => $originalAmount,
            'current_amount' => $currentAmount,
            'difference' => $currentAmount - $originalAmount,
            'original_rate' => $originalRate,
            'current_rate' => $currentRate,
            'rate_difference' => $currentRate - $originalRate
        ];
    }
    
    public function getCurrencyRates($date = null) {
        if ($date === null) {
            $date = date('Y-m-d');
        }
        
        $sql = "SELECT mu.kode_mata_uang, mu.nama_mata_uang, mu.simbol, 
                       COALESCE(km.nilai_kurs, 1) as kurs
                FROM mata_uang mu
                LEFT JOIN kurs_mata_uang km ON mu.id = km.id_mata_uang AND km.tanggal_kurs = ?
                WHERE mu.status = 'aktif'
                ORDER BY mu.kode_mata_uang";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $date);
        $stmt->execute();
        
        $currencies = [];
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $currencies[] = $row;
        }
        
        return $currencies;
    }
    
    public function validateRate($currency, $rate) {
        $sql = "SELECT AVG(nilai_kurs) as avg_rate 
                FROM kurs_mata_uang km
                JOIN mata_uang mu ON km.id_mata_uang = mu.id
                WHERE mu.kode_mata_uang = ? AND km.tanggal_kurs >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $currency);
        $stmt->execute();
        $result = $stmt->get_result();
        $avgRate = $result->fetch_assoc()['avg_rate'] ?? 0;
        
        if ($avgRate > 0) {
            $deviation = abs($rate - $avgRate) / $avgRate;
            return $deviation < 0.5; 
        }
        
        return true;
    }
    
    public function formatAmount($amount, $currency = 'IDR') {
        $sql = "SELECT simbol, decimal_places FROM mata_uang WHERE kode_mata_uang = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $currency);
        $stmt->execute();
        $result = $stmt->get_result();
        $currencyInfo = $result->fetch_assoc();
        
        if ($currencyInfo) {
            $decimalPlaces = $currencyInfo['decimal_places'] ?? 2;
            $symbol = $currencyInfo['simbol'] ?? $currency;
            
            return $symbol . ' ' . number_format($amount, $decimalPlaces, ',', '.');
        }
        
        return number_format($amount, 2, ',', '.');
    }
    
    public function getRateTrend($currency, $days = 30) {
        $startDate = date('Y-m-d', strtotime("-$days days"));
        $endDate = date('Y-m-d');
        
        $rates = $this->getHistoricalRates($currency, $startDate, $endDate);
        
        if (count($rates) < 2) {
            return 'stable';
        }
        
        $firstRate = $rates[0]['nilai_kurs'];
        $lastRate = $rates[count($rates) - 1]['nilai_kurs'];
        
        $change = ($lastRate - $firstRate) / $firstRate;
        
        if ($change > 0.05) {
            return 'up';
        } elseif ($change < -0.05) {
            return 'down';
        } else {
            return 'stable';
        }
    }
}

function convertCurrency($amount, $fromCurrency, $toCurrency = 'IDR', $date = null) {
    $converter = new CurrencyConverter();
    return $converter->convert($amount, $fromCurrency, $toCurrency, $date);
}

function getExchangeRate($fromCurrency, $toCurrency = 'IDR', $date = null) {
    $converter = new CurrencyConverter();
    return $converter->getExchangeRate($fromCurrency, $toCurrency, $date);
}

function formatCurrency($amount, $currency = 'IDR') {
    $converter = new CurrencyConverter();
    return $converter->formatAmount($amount, $currency);
}

function updateAllExchangeRates() {
    $converter = new CurrencyConverter();
    return $converter->updateExchangeRates();
}

function getCurrencyRates($date = null) {
    $converter = new CurrencyConverter();
    return $converter->getCurrencyRates($date);
}

function calculateExchangeDifference($amount, $fromCurrency, $toCurrency, $originalDate, $currentDate = null) {
    $converter = new CurrencyConverter();
    return $converter->calculateExchangeDifference($amount, $fromCurrency, $toCurrency, $originalDate, $currentDate);
}
?>
