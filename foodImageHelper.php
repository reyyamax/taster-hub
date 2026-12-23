<?php

if (!function_exists("foodImageUrl")) {
    function foodImageUrl($storedPath, $fallback = "resources/add_p.png")
    {
        $storedPath = trim(str_replace("\\", "/", (string)$storedPath));
        $storedPath = preg_replace('#/+#', '/', $storedPath);

        if ($storedPath === "" || $storedPath === "add_p.png") {
            return $fallback;
        }


        if (preg_match('#^(https?://|data:)#i', $storedPath)) {
            return $storedPath;
        }

        $filename = basename($storedPath);
        if ($filename === "" || $filename === "." || $filename === "..") {
            return $fallback;
        }

        $encodedFilename = rawurlencode($filename);
        $storedLocalPath = "";
        $candidates = array();


        if (
            (strpos($storedPath, "uploads/") === 0 ||
                strpos($storedPath, "resources/") === 0 ||
                strpos($storedPath, "resource/") === 0) &&
            strpos($storedPath, "../") === false
        ) {
            $storedLocalPath = $storedPath;
            $candidates[] = $storedPath;
        }


        $candidates[] = "uploads/" . $encodedFilename;


        $candidates[] = "resources/food_images/" . $encodedFilename;
        $candidates[] = "resources/all_images/" . $encodedFilename;
        $candidates[] = "resources/uploads/" . $encodedFilename;
        $candidates[] = "resource/food_images/" . $encodedFilename;
        $candidates[] = "resource/all_images/" . $encodedFilename;

        foreach (array_unique($candidates) as $candidate) {
            $serverPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(
                "/",
                DIRECTORY_SEPARATOR,
                rawurldecode($candidate)
            );
            if (is_file($serverPath)) {
                return $candidate;
            }
        }


        return $storedLocalPath !== "" ? $storedLocalPath : $fallback;
    }
}
