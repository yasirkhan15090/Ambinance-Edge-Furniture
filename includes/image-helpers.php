<?php
/**
 * Image Helper Functions
 * Generate responsive images with srcset
 */

/**
 * Generate responsive image tag
 * @param string $src Original image source
 * @param string $alt Alt text
 * @param array $options Additional options
 * @return string HTML img tag
 */
function responsiveImage($src, $alt = '', $options = []) {
    $class = $options['class'] ?? '';
    $loading = $options['loading'] ?? 'lazy';
    $sizes = $options['sizes'] ?? '(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw';
    
    // Generate srcset if image exists
    $srcset = '';
    if (!empty($src)) {
        // For now, use the same image at different sizes
        // In production, you'd generate actual resized versions
        $srcset = "$src 480w, $src 800w, $src 1200w";
    }
    
    $html = '<img src="' . h($src) . '"';
    
    if ($srcset) {
        $html .= ' srcset="' . h($srcset) . '"';
        $html .= ' sizes="' . h($sizes) . '"';
    }
    
    $html .= ' alt="' . h($alt) . '"';
    $html .= ' loading="' . h($loading) . '"';
    
    if ($class) {
        $html .= ' class="' . h($class) . '"';
    }
    
    $html .= '>';
    
    return $html;
}

/**
 * Get optimized image URL
 * @param string $src Original image
 * @param int $width Target width
 * @return string Optimized image URL
 */
function getOptimizedImage($src, $width = null) {
    if (empty($src)) return '';
    
    // Check if browser supports WebP (simplified check)
    $supportsWebP = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'image/webp') !== false;
    
    if ($supportsWebP) {
        // In a real environment, you'd check if .webp exists
        $webpPath = preg_replace('/\.(jpg|jpeg|png)$/i', '.webp', $src);
        // For simulation, we'll assume it exists if we find the .webp counterpart
        return $webpPath;
    }
    
    return $src;
}
