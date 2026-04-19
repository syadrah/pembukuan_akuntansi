<?php

if (!function_exists('exportToExcel')) {
    function exportToExcel(array $data, string $filename, array $headers = [])
    {
        if (headers_sent()) {
            return;
        }

        header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
        header("Content-Disposition: attachment; filename=\"{$filename}.xls\"");
        header("Pragma: no-cache");
        header("Expires: 0");

        echo chr(0xEF) . chr(0xBB) . chr(0xBF);

        echo "<table border='1'>";

        if (!empty($headers)) {
            echo "<tr>";
            foreach ($headers as $header) {
                echo "<th style='background:#eee'>" . htmlspecialchars($header) . "</th>";
            }
            echo "</tr>";
        }

        foreach ($data as $row) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars((string)$value) . "</td>";
            }
            echo "</tr>";
        }

        echo "</table>";
        exit;
    }
}

if (!function_exists('exportToCSV')) {
    function exportToCSV(array $data, string $filename, array $headers = [])
    {
        if (headers_sent()) {
            return;
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header("Content-Disposition: attachment; filename=\"{$filename}.csv\"");
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');

        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        if (!empty($headers)) {
            fputcsv($output, $headers);
        }

        foreach ($data as $row) {
            fputcsv($output, $row);
        }

        fclose($output);
        exit;
    }
}
