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
 
    public function displayInTable() {
        $role     = isset($_SESSION['role'])      ? $_SESSION['role']      : 'guest';
        $loggedIn = isset($_SESSION['logged_in']) ? $_SESSION['logged_in'] : false;

        $pid            = (int)$this->productId;
        $nameEsc        = htmlspecialchars($this->productName);
        $catEsc         = htmlspecialchars($this->category);
        $photoFile      = htmlspecialchars($this->defaultPhoto);
        $priceFormatted = number_format((float)$this->price, 2);

        if ($loggedIn && $role === 'employee') {
            $actions  = '<a href="view.php?id=' . $pid . '">View</a> ';
            $actions .= '<a href="edit.php?id=' . $pid . '">Edit</a>';
        } else {
            $actions  = '<a href="view.php?id=' . $pid . '">View</a> ';
            $actions .= '<a href="add_to_basket.php?id=' . $pid . '">Add to Basket</a>';
        }

        $html  = '<tr>';
        $html .= '<td><img src="images/' . $photoFile . '" alt="' . $nameEsc . '" width="80"></td>';
        $html .= '<td><a href="view.php?id=' . $pid . '">' . $pid . '</a></td>';
        $html .= '<td>' . $nameEsc . '</td>';
        $html .= '<td>' . $catEsc . '</td>';
        $html .= '<td>$' . $priceFormatted . '</td>';
        $html .= '<td>' . (int)$this->quantity . '</td>';
        $html .= '<td>' . $actions . '</td>';
        $html .= '</tr>';

        return $html;
    }

    public function displayProductPage() {
        $role     = isset($_SESSION['role'])      ? $_SESSION['role']      : 'guest';
        $loggedIn = isset($_SESSION['logged_in']) ? $_SESSION['logged_in'] : false;

        $pid      = (int)$this->productId;
        $nameEsc  = htmlspecialchars($this->productName);
        $catEsc   = htmlspecialchars($this->category);
        $descEsc  = htmlspecialchars($this->description);
        $price    = number_format((float)$this->price, 2);
        $qty      = (int)$this->quantity;
        $rating   = htmlspecialchars($this->rating);
        $photo1   = htmlspecialchars($this->photo1);
        $photo2   = htmlspecialchars($this->photo2);
        $photo3   = htmlspecialchars($this->photo3);
        $defPhoto = htmlspecialchars($this->defaultPhoto);

        $isEmployee = ($loggedIn && $role === 'employee');

        $def1 = ($this->defaultPhoto === $this->photo1) ? ' checked' : '';
        $def2 = ($this->defaultPhoto === $this->photo2) ? ' checked' : '';
        $def3 = ($this->defaultPhoto === $this->photo3) ? ' checked' : '';
        if ($def1 === '' && $def2 === '' && $def3 === '') {
            $def1 = ' checked';
        }

        $disabledAlways   = ' disabled';
        $disabledCustomer = $isEmployee ? '' : ' disabled';
        $radioDisabled    = $isEmployee ? '' : ' disabled';

        $categories = ['Embroidery', 'Cushions', 'Wall Art', 'Clothing',
                       'Accessories', 'Home Decor', 'Bags', 'Tableware'];

        $html  = '<main>';
        $html .= '<h2>Product Detail</h2>';

        $html .= '<section>';
        $html .= '<h3>Photos</h3>';
        $html .= '<figure>';
        $html .= '<img src="images/' . $defPhoto . '" alt="' . $nameEsc . '" width="300">';
        $html .= '<figcaption>' . $nameEsc . ' — Default Photo</figcaption>';
        $html .= '</figure>';
        $html .= '<figure>';
        $html .= '<img src="images/' . $photo1 . '" alt="Photo 1" width="100"> ';
        $html .= '<img src="images/' . $photo2 . '" alt="Photo 2" width="100"> ';
        $html .= '<img src="images/' . $photo3 . '" alt="Photo 3" width="100">';
        $html .= '</figure>';
        $html .= '</section>';

        $html .= '<section>';
        $html .= '<form method="post" action="edit.php">';
        $html .= '<input type="hidden" name="product_id" value="' . $pid . '">';

        $html .= '<fieldset>';
        $html .= '<legend>Product Information</legend>';

        $html .= '<p><label>Product ID:<br>';
        $html .= '<input type="text" name="product_id_display" value="' . $pid . '"' . $disabledAlways . '>';
        $html .= '</label></p>';

        $html .= '<p><label>Product Name:<br>';
        $html .= '<input type="text" name="product_name" value="' . $nameEsc . '"' . $disabledAlways . '>';
        $html .= '</label></p>';

        $html .= '<p><label>Category:<br>';
        $html .= '<select name="category"' . $disabledAlways . '>';
        foreach ($categories as $cat) {
            $sel   = ($cat === $this->category) ? ' selected' : '';
            $catHe = htmlspecialchars($cat, ENT_QUOTES, 'UTF-8');
            $html .= '<option value="' . $catHe . '"' . $sel . '>' . $catHe . '</option>';
        }
        $html .= '</select></label></p>';

        $html .= '<p><label>Description:<br>';
        $html .= '<textarea name="description" rows="5" cols="50"' . $disabledCustomer . '>';
        $html .= $descEsc;
        $html .= '</textarea></label></p>';

        $html .= '<p><label>Price ($):<br>';
        $html .= '<input type="number" name="price" value="' . $price . '" step="0.01" min="0"' . $disabledCustomer . '>';
        $html .= '</label></p>';

        $html .= '<p><label>Quantity:<br>';
        $html .= '<input type="number" name="quantity" value="' . $qty . '" min="0"' . $disabledCustomer . '>';
        $html .= '</label></p>';

        $html .= '<p><label>Rating:<br>';
        $html .= '<input type="text" name="rating" value="' . $rating . '"' . $disabledAlways . '>';
        $html .= '</label></p>';

        $html .= '<fieldset>';
        $html .= '<legend>Default Photo</legend>';
        $html .= '<label><input type="radio" name="default_photo" value="' . $photo1 . '"' . $def1 . $radioDisabled . '> Photo 1</label><br>';
        $html .= '<label><input type="radio" name="default_photo" value="' . $photo2 . '"' . $def2 . $radioDisabled . '> Photo 2</label><br>';
        $html .= '<label><input type="radio" name="default_photo" value="' . $photo3 . '"' . $def3 . $radioDisabled . '> Photo 3</label>';
        $html .= '</fieldset>';

        $html .= '</fieldset>';

        if ($isEmployee) {
            $html .= '<p><input type="submit" value="Save Changes"></p>';
        }

        $html .= '</form>';

        if (!$isEmployee) {
            $html .= '<p>';
            $html .= '<a href="products.php">Back to Products</a> | ';
            $html .= '<a href="add_to_basket.php?id=' . $pid . '">Add to Basket</a>';
            $html .= '</p>';
        } else {
            $html .= '<p><a href="products.php">Back to Products</a></p>';
        }

        $html .= '</section>';
        $html .= '</main>';

        return $html;
    }
}