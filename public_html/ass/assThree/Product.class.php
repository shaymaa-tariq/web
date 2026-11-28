<?php

class Product {

    private $productId;
    private $productName;
    private $category;
    private $description;
    private $price;
    private $quantity;
    private $rating;
    private $photo1;
    private $photo2;
    private $photo3;
    private $defaultPhoto;

    public function __set($name, $value) {
        $map = [
            'product_id'    => 'productId',
            'product_name'  => 'productName',
            'category'      => 'category',
            'description'   => 'description',
            'price'         => 'price',
            'quantity'      => 'quantity',
            'rating'        => 'rating',
            'photo1'        => 'photo1',
            'photo2'        => 'photo2',
            'photo3'        => 'photo3',
            'default_photo' => 'defaultPhoto',
        ];
        if (isset($map[$name])) {
            $this->{$map[$name]} = $value;
        }
    }

    public function __construct(
        $productId    = null,
        $productName  = null,
        $category     = null,
        $description  = null,
        $price        = null,
        $quantity     = null,
        $rating       = null,
        $photo1       = null,
        $photo2       = null,
        $photo3       = null,
        $defaultPhoto = null
    ) {
       
    if ($productId    !== null) $this->productId    = $productId;
        if ($productName  !== null) $this->productName  = $productName;
        if ($category     !== null) $this->category     = $category;
        if ($description  !== null) $this->description  = $description;
        if ($price        !== null) $this->price        = $price;
        if ($quantity     !== null) $this->quantity     = $quantity;
        if ($rating       !== null) $this->rating       = $rating;
        if ($photo1       !== null) $this->photo1       = $photo1;
        if ($photo2       !== null) $this->photo2       = $photo2;
        if ($photo3       !== null) $this->photo3       = $photo3;
        if ($defaultPhoto !== null) $this->defaultPhoto = $defaultPhoto;
    }

    public function getProductId()    { return $this->productId;    }
    public function getProductName()  { return $this->productName;  }
    public function getCategory()     { return $this->category;     }
    public function getDescription()  { return $this->description;  }
    public function getPrice()        { return $this->price;        }
    public function getQuantity()     { return $this->quantity;     }
    public function getRating()       { return $this->rating;       }
    public function getPhoto1()       { return $this->photo1;       }
    public function getPhoto2()       { return $this->photo2;       }
    public function getPhoto3()       { return $this->photo3;       }
    public function getDefaultPhoto() { return $this->defaultPhoto; }

 
    public function setProductId($v)    { $this->productId    = $v; }
    public function setProductName($v)  { $this->productName  = $v; }
    public function setCategory($v)     { $this->category     = $v; }
    public function setDescription($v)  { $this->description  = $v; }
    public function setPrice($v)        { $this->price        = $v; }
    public function setQuantity($v)     { $this->quantity     = $v; }
    public function setRating($v)       { $this->rating       = $v; }
    public function setPhoto1($v)       { $this->photo1       = $v; }
    public function setPhoto2($v)       { $this->photo2       = $v; }
    public function setPhoto3($v)       { $this->photo3       = $v; }
    public function setDefaultPhoto($v) { $this->defaultPhoto = $v; }
 
   
    private function categorySlug() {
        $slug = strtolower(trim($this->category));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-');
    }

   
    public function displayProductPage() {
        $role     = isset($_SESSION['role'])      ? $_SESSION['role']      : 'guest';
        $loggedIn = isset($_SESSION['logged_in']) ? $_SESSION['logged_in'] : false;

        $pid            = (int)$this->productId;
        $nameEsc        = htmlspecialchars($this->productName);
        $catEsc         = htmlspecialchars($this->category);
        $catSlug        = $this->categorySlug();
        $photoFile      = htmlspecialchars($this->defaultPhoto);
        $priceFormatted = number_format((float)$this->price, 2);

        $photos = [
            htmlspecialchars($this->photo1),
            htmlspecialchars($this->photo2),
            htmlspecialchars($this->photo3),
        ];

        $thumbs = '';
        foreach ($photos as $photo) {
            $thumbClass = ($photo === $photoFile) ? 'thumb-active' : 'thumb';
            $thumbs   .= '<a class="' . $thumbClass . '" href="view.php?id=' . $pid . '">';
            $thumbs   .= '<img src="images/' . $photo . '" alt="' . $nameEsc . ' thumbnail">';
            $thumbs   .= '</a>';
        }

        $isEmployee = ($loggedIn && $role === 'employee');
        if ($isEmployee) {
            $secondBtn = '<a class="btn btn-edit" href="edit.php?id=' . $pid . '">Edit</a>';
        } else {
            $secondBtn = '<a class="btn btn-basket" href="add_to_basket.php?id=' . $pid . '">+ Basket</a>';
        }

        $html  = '<article class="product-card">';
        $html .= '<img class="card-photo" src="images/' . $photoFile . '" alt="' . $nameEsc . '">';
        $html .= '<h3 class="card-id"><a href="view.php?id=' . $pid . '">#' . $pid . '</a></h3>';
        $html .= '<p class="card-name">' . $nameEsc . '</p>';

        $html .= '<div class="card-thumbs">' . $thumbs . '</div>';

        $html .= '<span class="badge badge-' . $catSlug . '">' . $catEsc . '</span>';
        $html .= '<p class="card-price">$' . $priceFormatted . '</p>';

        $html .= '<nav class="card-actions">';
        $html .= '<a class="btn btn-neutral" href="view.php?id=' . $pid . '">View</a>';
        $html .= $secondBtn;
        $html .= '</nav>';

        $html .= '</article>';

        return $html;
    }
}