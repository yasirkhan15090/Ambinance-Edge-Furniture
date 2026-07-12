<?php
/**
 * SEO Helper Functions
 * Generate meta tags, structured data, and optimize for search engines
 */

/**
 * Get SEO title for page
 */
function getSEOTitle($page, $data = []) {
    $siteName = getSetting('site_name', 'AE Furniture');
    $brand = "AE Furniture (aefurniture)";
    
    $titles = [
        'home' => "Luxury Furniture UK | Premium & Designer Home Furnishings | $siteName",
        'shop' => "Premium Furniture UK | Modern & Designer Collections | $siteName",
        'product' => ($data['product_name'] ?? 'Premium Piece') . " | Luxury Furniture UK | $siteName",
        'cart' => "Shopping Cart | Premium Interior Furniture | $siteName",
        'checkout' => "Secure Checkout | High-End Furniture UK | $siteName",
        'wishlist' => "Your Exclusive Furniture Wishlist | $siteName",
        'about' => "The Legacy of $siteName | Bespoke & Handcrafted British Furniture",
        'contact' => "Contact Our UK Furniture Store | London & Manchester Local Delivery"
    ];
    
    return $titles[$page] ?? "$siteName | Best Luxury Furniture Store UK";
}

/**
 * Get Canonical URL
 */
function getCanonicalURL() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    $requestUri = strtok($_SERVER['REQUEST_URI'], '?');
    
    // Standardize domain to aefurniture.co.uk if on production, otherwise use current host
    $domain = ($host === 'localhost') ? 'localhost/luxury-furniture' : 'aefurniture.co.uk';
    
    return $protocol . "://" . $domain . $requestUri;
}

/**
 * Get SEO description for page
 */
function getSEODescription($page, $data = []) {
    $descriptions = [
        'home' => 'Shop the best luxury furniture in the UK. Discover premium home furniture, designer sofas, and high-end beds. Handcrafted, bespoke interior solutions for modern living.',
        'shop' => 'Browse our UK furniture shop for exclusive sofas, dining tables, and bedroom sets. The best premium furniture online with nationwide UK delivery.',
        'product' => ($data['product_description'] ?? 'Exclusive designer furniture piece. Handcrafted in the UK with premium materials and contemporary minimalist design.') . " Shop high-end home decor online.",
        'cart' => 'Complete your purchase of premium home furniture. Secure checkout for the best designer pieces in the UK.',
        'checkout' => 'Securely buy luxury furniture online. Fast UK shipping on designer beds, sofas, and dining collections.',
        'wishlist' => 'View your saved high-end furniture items. Create your dream interior with our exclusive UK collection.',
        'about' => 'Learn how AE Furniture delivers the best quality furniture in the UK. Handcrafted, bespoke designs for elite interior design projects.',
        'contact' => 'Get in touch with our UK furniture store. Expert advice on luxury home furniture and premium interior design.'
    ];
    
    return $descriptions[$page] ?? 'Premium furniture for discerning homeowners in the UK. Best quality and bespoke designs.';
}

/**
 * Generate Open Graph meta tags
 */
function generateOGTags($page, $data = []) {
    $siteName = getSetting('site_name', 'AE Furniture');
    $siteUrl = rtrim(getSetting('site_url', 'https://aefurniture.co.uk'), '/');
    $title = getSEOTitle($page, $data);
    $description = getSEODescription($page, $data);
    $image = $data['og_image'] ?? $siteUrl . '/assets/images/og-default.jpg';
    $url = getCanonicalURL();
    
    ?>
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo h($url); ?>">
    <meta property="og:title" content="<?php echo h($title); ?>">
    <meta property="og:description" content="<?php echo h($description); ?>">
    <meta property="og:image" content="<?php echo h($image); ?>">
    <meta property="og:site_name" content="<?php echo h($siteName); ?>">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo h($url); ?>">
    <meta property="twitter:title" content="<?php echo h($title); ?>">
    <meta property="twitter:description" content="<?php echo h($description); ?>">
    <meta property="twitter:image" content="<?php echo h($image); ?>">
    <?php
}

/**
 * Generate Organization Schema (Branding)
 */
function generateOrganizationSchema() {
    $siteName = getSetting('site_name', 'AE Furniture');
    $siteUrl = rtrim(getSetting('site_url', 'https://aefurniture.co.uk'), '/');
    
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $siteName,
        'alternateName' => 'aefurniture',
        'url' => $siteUrl,
        'logo' => $siteUrl . '/assets/images/logo.png',
        'sameAs' => [
            getSetting('facebook_url', '#'),
            getSetting('instagram_url', '#')
        ],
        'contactPoint' => [
            '@type' => 'ContactPoint',
            'telephone' => getSetting('contact_phone', ''),
            'contactType' => 'customer service',
            'email' => getSetting('contact_email', '')
        ]
    ];
    
    ?>
    <script type="application/ld+json">
    <?php echo json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES); ?>
    </script>
    <?php
}

/**
 * Generate Local Business Schema
 */
function generateLocalBusinessSchema() {
    $siteName = getSetting('site_name', 'AE Furniture');
    $siteUrl = rtrim(getSetting('site_url', 'https://aefurniture.co.uk'), '/');
    
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'FurnitureStore',
        'name' => $siteName,
        'image' => $siteUrl . '/assets/images/logo.png',
        '@id' => $siteUrl,
        'url' => $siteUrl,
        'telephone' => getSetting('contact_phone', ''),
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => 'High Court, 18 Middle Hillgate',
            'addressLocality' => 'Stockport',
            'postalCode' => 'SK1 3AY',
            'addressCountry' => 'GB'
        ],
        'geo' => [
            '@type' => 'GeoCoordinates',
            'latitude' => 53.4046,
            'longitude' => -2.1558
        ],
        'openingHoursSpecification' => [
            [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'opens' => '09:00',
                'closes' => '18:00'
            ],
            [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => 'Saturday',
                'opens' => '10:00',
                'closes' => '16:00'
            ]
        ]
    ];
    
    ?>
    <script type="application/ld+json">
    <?php echo json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES); ?>
    </script>
    <?php
}

/**
 * Generate product structured data (Schema.org)
 */
function generateProductSchema($product) {
    $siteName = getSetting('site_name', 'Ambiance Edge Furniture');
    $siteUrl = getSetting('site_url', 'https://example.com');
    
    $schema = [
        '@context' => 'https://schema.org/',
        '@type' => 'Product',
        'name' => $product['name'],
        'description' => $product['description'] ?? $product['short_description'] ?? '',
        'image' => $product['featured_image'] ?? '',
        'brand' => [
            '@type' => 'Brand',
            'name' => $siteName
        ],
        'offers' => [
            '@type' => 'Offer',
            'url' => $siteUrl . '/product.php?id=' . $product['id'],
            'priceCurrency' => 'GBP',
            'price' => $product['price'],
            'itemCondition' => 'https://schema.org/NewCondition',
            'availability' => $product['is_available'] ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'seller' => [
                '@type' => 'Organization',
                'name' => $siteName
            ]
        ]
    ];
    
    // Add rating if available
    if (!empty($product['avg_rating']) && $product['avg_rating'] > 0) {
        $schema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => number_format($product['avg_rating'], 1),
            'reviewCount' => max(1, $product['review_count'] ?? 0),
            'bestRating' => '5',
            'worstRating' => '1'
        ];
    }

    // Add individual reviews if available
    if (isset($product['reviews']) && !empty($product['reviews'])) {
        $schema['review'] = [];
        foreach (array_slice($product['reviews'], 0, 5) as $review) {
            $schema['review'][] = [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $review['user_name']],
                'datePublished' => date('Y-m-d', strtotime($review['created_at'])),
                'reviewBody' => $review['review_text'],
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => $review['rating'],
                    'bestRating' => '5',
                    'worstRating' => '1'
                ]
            ];
        }
    }
    
    ?>
    <script type="application/ld+json">
    <?php echo json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES); ?>
    </script>
    <?php
}

/**
 * Generate breadcrumb structured data
 */
function generateBreadcrumbSchema($breadcrumbs) {
    $siteUrl = getSetting('site_url', 'https://example.com');
    
    $items = [];
    foreach ($breadcrumbs as $index => $crumb) {
        $items[] = [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => $crumb['name'],
            'item' => $siteUrl . '/' . $crumb['url']
        ];
    }
    
    $schema = [
        '@context' => 'https://schema.org/',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $items
    ];
    
    ?>
    <script type="application/ld+json">
    <?php echo json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES); ?>
    </script>
    <?php
}
