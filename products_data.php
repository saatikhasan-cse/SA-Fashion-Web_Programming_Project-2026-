<?php
// Simple product catalog. Prices are in Bangladeshi Taka (৳).
// $products = [
//     ["id" => 1, "name" => "Classic Cotton T-Shirt", "category" => "Men's", "price" => 650, "image" => "https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=600"],
//     ["id" => 2, "name" => "Casual Denim Shirt", "category" => "Men's", "price" => 1250, "image" => "https://images.unsplash.com/photo-1596755389378-c31d21fd1273?w=600"],
//     ["id" => 3, "name" => "Floral Summer Dress", "category" => "Women's", "price" => 1450, "image" => "https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=600"],
//     ["id" => 4, "name" => "Everyday Kurti", "category" => "Women's", "price" => 990, "image" => "https://images.unsplash.com/photo-1583391733958-d2f8b7f7f2c7?w=600"],
//     ["id" => 5, "name" => "Kids Printed T-Shirt", "category" => "Child's", "price" => 450, "image" => "https://images.unsplash.com/photo-1519238263530-99bdd11df2ea?w=600"],
//     ["id" => 6, "name" => "Kids Casual Set", "category" => "Child's", "price" => 850, "image" => "https://images.unsplash.com/photo-1519238263530-99bdd11df2ea?w=600"],
//     ["id" => 7, "name" => "New Season Oversized Tee", "category" => "New Arrivals", "price" => 780, "image" => "https://images.unsplash.com/photo-1503342217505-b0a15ec3261c?w=600"],
//     ["id" => 8, "name" => "Elegant Women's Top", "category" => "New Arrivals", "price" => 1100, "image" => "https://images.unsplash.com/photo-1485968579580-b6d095142e6e?w=600"]
// ];


// <?php
// SA Fashion product catalog.
// Replace product photos inside images/ using the exact filenames below.
// Men's: 7 | Women's: 7 | Child's: 7 | New Arrivals: 10
$products = [
    ["id" => 1, "name" => "Classic Cotton T-Shirt", "category" => "Men's", "price" => 650, "image" => "https://cdna.lystit.com/1040/1300/n/photos/coutr/d00dfe1d/900x1200/polo-ralph-lauren-White-Classic-Cotton-T-Shirt.jpeg"],
    ["id" => 2, "name" => "Denim Henley Shirts", "category" => "Men's", "price" => 1250, "image" => "assets/Men/denimhenley.jpg"],
    ["id" => 3, "name" => "Men's Polo Shirt", "category" => "Men's", "price" => 850, "image" => "https://i5.walmartimages.com/seo/Polo-Shirt-for-Men-Solid-Color-Long-Sleeve-Button-Placket-Ribbed-Hem-Casual-Fall-Winter-Shirts-Black-XL_b5b308a4-bfe2-41d1-959e-03fda5fc5f49.ab29253f4009f1b105ed36590b91c1cc.jpeg"],
    ["id" => 4, "name" => "Men's Stylish Shirt", "category" => "Men's", "price" => 1100, "image" => "https://i.pinimg.com/736x/e9/a6/5c/e9a65c022f678fa0b26c266b94e02fcf.jpg"],
    ["id" => 5, "name" => "Men's Oversized T-Shirt", "category" => "Men's", "price" => 750, "image" => "assets/Men/oversize.jpg"],
    ["id" => 6, "name" => "Men's Denim Jeans", "category" => "Men's", "price" => 1450, "image" => "https://lsco.scene7.com/is/image/lsco/045116137-front-pdp-ld?fmt=jpeg&qlt=70&resMode=sharp2&fit=crop,1&op_usm=0.6,0.6,8&wid=2000&hei=2500"],
    ["id" => 7, "name" => "Men's Summer Panjabi", "category" => "Men's", "price" => 1350, "image" => "assets/Men/panjabi.jpg"],
    ["id" => 8, "name" => "Floral Summer Dress", "category" => "Women's", "price" => 1450, "image" => "assets/Women/dress.jpg"],
    ["id" => 9, "name" => "Everyday Kurti", "category" => "Women's", "price" => 990, "image" => "assets/Women/kurti.jpg"],
    ["id" => 10, "name" => "Women's Casual Top", "category" => "Women's", "price" => 850, "image" => "assets/Women/top.jpg"],
    ["id" => 11, "name" => "Women's Long Kurti", "category" => "Women's", "price" => 1250, "image" => "assets/Women/longkurti.jpg"],
    ["id" => 12, "name" => "Women's Denim Jacket", "category" => "Women's", "price" => 1750, "image" => "assets/Women/denimjacket.jpg"],
    ["id" => 13, "name" => "Women's Palazzo", "category" => "Women's", "price" => 950, "image" => "assets/Women/palazzo.jpg"],
    ["id" => 14, "name" => "Women's Co-ord Set", "category" => "Women's", "price" => 1650, "image" => "assets/Women/coordset.jpg"],
    ["id" => 15, "name" => "Kids Printed T-Shirt", "category" => "Child's", "price" => 450, "image" => "assets/Kid/kidstshirt.jpg"],
    ["id" => 16, "name" => "Kids Casual Set", "category" => "Child's", "price" => 850, "image" => "assets/Kid/kidscasualset.jpg"],
    ["id" => 17, "name" => "Kids Graphic T-Shirt", "category" => "Child's", "price" => 480, "image" => "assets/Kid/kidsgrafictshirt.jpg"],
    ["id" => 18, "name" => "Kids Cotton Shorts", "category" => "Child's", "price" => 400, "image" => "assets/Kid/kidscottonshorts.jpg"],
    ["id" => 19, "name" => "Kids Party Dress", "category" => "Child's", "price" => 4550, "image" => "assets/Kid/kidspartydress.jpg"],
    ["id" => 20, "name" => "Kids Denim Pants", "category" => "Child's", "price" => 1790, "image" => "assets/Kid/kidsdenimpants.jpg"],
    ["id" => 21, "name" => "Kids Hoodie", "category" => "Child's", "price" => 1400, "image" => "assets/Kid/kidshoodie.jpg"],
    ["id" => 22, "name" => "New Season Oversized Tee", "category" => "New Arrivals", "price" => 780, "image" => "assets/New Arrival/new1.jpg"],
    ["id" => 23, "name" => "Elegant Women's Top", "category" => "New Arrivals", "price" => 1100, "image" => "assets/New Arrival/new2.jpg"],
    ["id" => 24, "name" => "New Arrival Denim Shirt", "category" => "New Arrivals", "price" => 1350, "image" => "assets/New Arrival/new3.jpg"],
    ["id" => 25, "name" => "New Arrival Summer Dress", "category" => "New Arrivals", "price" => 1550, "image" => "assets/New Arrival/new4.jpg"],
    ["id" => 26, "name" => "New Arrival Polo Shirt", "category" => "New Arrivals", "price" => 890, "image" => "assets/New Arrival/new5.jpg"],
    ["id" => 27, "name" => "New Arrival Kids Set", "category" => "New Arrivals", "price" => 1220, "image" => "assets/New Arrival/new6.jpg"],
    ["id" => 28, "name" => "New Arrival Casual Kurti", "category" => "New Arrivals", "price" => 1150, "image" => "assets/New Arrival/new7.jpg"],
    ["id" => 29, "name" => "New Arrival Denim Jeans", "category" => "New Arrivals", "price" => 1990, "image" => "assets/New Arrival/new8.jpg"],
    ["id" => 30, "name" => "New Arrival Co-ord Set", "category" => "New Arrivals", "price" => 2990, "image" => "assets/New Arrival/new9.jpg"],
    ["id" => 31, "name" => "New Arrival Graphic Tee", "category" => "New Arrivals", "price" => 820, "image" => "assets/New Arrival/new10.jpg"]
];
