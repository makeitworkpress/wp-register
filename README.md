# wp-register
WordPress has many registration tasks. WP Register makes registering custom blocks, image sizes, menus, post types, taxonomies, sidebars and widgets easy. 

WP Register is maintained by [Make it WorkPress](https://makeitwork.press/scripts/wp-register/).

## Requirements
* PHP 7.1 or higher.
* WordPress. Registering a block from the path to a ``block.json`` file requires a WordPress version in which ``register_block_type`` accepts such a path (5.8 or higher).

## Usage
Include the WP_Register class in your plugin, theme or child theme file. Require it in your file, use an autoloader or include it using composer. You can read more about autoloading in [the readme of wp-autoload](https://github.com/makeitworkpress/wp-autoload).

The class is located in ``src/Register.php`` and uses the namespace ``MakeitWorkPress\WP_Register``. The ``composer.json`` of this package
defines the package name ``makeitworkpress/wp-register`` and maps this namespace to the ``src`` folder (PSR-4), so the class is autoloaded when you include the package through composer.

If you require the file manually, note that the file stops execution if ``ABSPATH`` is not defined, so it should be loaded within WordPress.

### Build your array with registrations
You can add the types you want to register through an multidimensional array, as explained in the example below

```php
$registrations = [
    'blocks' => [
        [
            'type'  => 'custom/block-type',                     // The type, object or json path for the custom gutenberg block
            'args'  => ['style' => 'custom-block-type-style']   // The arguments for registering a block, following the arguments in the codex (optional). Blocks are registered on init.
        ]
    ],
    'image_sizes' => [
        [
            'name'   => 'fhd',
            'height' => 1080,
            'width'  => 1920,
            'crop'   => true
        ]
    ],
    'menus' => [
        'menu-location'     => __('Custom Menu Location', 'textdomain'),
        'another-location'  => __('AnotherCustom Menu Location', 'textdomain')
    ],     
    'post_types' => [
        [
            'name'          => 'beer', 
            'plural'        => __('Beers', 'textdomain'), 
            'singular'      => __('Beer', 'textdomain'), 
            'args'          => ['public' => true],      // Contains the arguments as they are supported by register_post_type. (optional)
            'taxonomies'    => ['category'],            // Connects existing taxonomies to this post type. Should be an array. (optional)
            'slug'          => 'slug',                  // Sets a custom slug, fastforward for the rewrite slug setting in arguments (optional)
            'icon'          => 'dashicons-coffee'       // Sets a custom wp-admin menu icon, fastforward for the menu_icon setting in arguments (optional)
        ]
    ],
    'sidebars' => [
        [
            'id'            => 'custom-sidebar', 
            'name'          => __('Custom Sidebar', 'textdomain'), 
            'description'   => __('Description for this sidebar', 'textdomain'),
            'before_widget' => '<section id="%1$s" class="widget %2$s">', // The opening element for the widget (optional)
            'after_widget'  => '</section>',  // The closing element for the widget (optional)
            'before_title'  => '<h3 class="widget-title">',  // The opening title tag for the widget (optional)
            'after_title'   => '</h3>' // The closing title tag for the widget (optional)
        ]
    ],    
    'taxonomies' => [
        [
            'name'      => 'type', 
            'object'    => 'beer', 
            'plural'    => __('Types', 'textdomain'), 
            'singular'  => __('Type', 'textdomain'),
            'args'      => ['hierarchical' => true], // Contains the arguments as they are supported by register_taxonomy. (optional)
            'slug'      => 'beer-type'               // Sets a custom slug, fastforward for the rewrite slug setting in arguments (optional)
       ]
    ],
    'widgets' => [
        'WidgetClass' // The name of your custom widget class, namespeced if using autoload
    ],
];
```
    
### Create instance
Create a new instance of the WP_Register class with your registration array and textdomain string as arguments in the following manner.

```php
$register = new MakeitWorkPress\WP_Register\Register( $registrations, 'textdomain' );
```

The Register class accepts two arguments, namely an ``Array $registrations`` and ``String $textdomain``.

| Parameter | Type | Default | Description |
| --- | --- | --- | --- |
| ``$registrations`` | array | ``[]`` | The registrations, keyed by registration type. Unknown keys and types which value is not an array are ignored. |
| ``$textdomain`` | string | ``''`` | An optional text domain for the default labels of post types and taxonomies, such as ``Add New %s``. These labels use the ``wp-register`` text domain, so translation tools can extract them. If a label has no ``wp-register`` translation, its translation from this text domain is used. |

Both arguments are stored in the public properties ``$register->register`` and ``$register->textdomain``. The class has no other public methods;
all registrations are performed through the constructor.

Preferably, create the instance before the WordPress hooks it uses have fired, for example directly in your ``functions.php`` or main plugin file.
If a hook has already fired when the instance is created, the registration is performed directly.

## Registration types
Each type is registered only once per instance, on the following WordPress hooks. Regardless of the order in your array, taxonomies are registered before
post types, so a post type can connect to a taxonomy of the same instance through its ``taxonomies`` key.

| Key | Hook | Registered with |
| --- | --- | --- |
| ``blocks`` | ``init``, or directly if it has already fired | ``register_block_type`` |
| ``image_sizes`` | ``after_setup_theme`` (priority 20), or directly if it has already fired | ``add_image_size`` |
| ``menus`` | ``after_setup_theme`` (priority 20), or directly if it has already fired | ``register_nav_menus`` |
| ``post_types`` | ``init``, or directly if it has already fired | ``register_post_type`` and ``register_taxonomy_for_object_type`` |
| ``sidebars`` | ``widgets_init``, or directly if it has already fired | ``register_sidebar`` |
| ``taxonomies`` | ``init``, or directly if it has already fired | ``register_taxonomy`` |
| ``widgets`` | ``widgets_init``, or directly if it has already fired | ``register_widget`` |

The library hooks into these WordPress actions, but does not add any filters or actions of its own. If a custom text domain is given, it adds a ``gettext_wp-register`` filter for the translation fallback.

### Blocks
Each block is an array with the following keys. Blocks without a ``type``, or with ``args`` that are not an array, are skipped.

| Key | Type | Default | Description |
| --- | --- | --- | --- |
| ``type`` | string or WP_Block_Type | - | Required. The block type name, the path to a folder containing a ``block.json`` file (or to the ``block.json`` file itself) or a ``WP_Block_Type`` instance. |
| ``args`` | array | ``[]`` | Optional arguments for ``register_block_type``. Can be omitted when registering from ``block.json``. |

### Image sizes
Each image size is an array with the following keys. Image sizes without a string ``name`` are skipped.

| Key | Type | Default | Description |
| --- | --- | --- | --- |
| ``name`` | string | - | Required. The name of the image size. |
| ``width`` | int | ``0`` | The width in pixels. |
| ``height`` | int | ``0`` | The height in pixels. |
| ``crop`` | bool or array | ``false`` | Whether to crop the image, or a crop position, as supported by ``add_image_size``. |

### Menus
An array of menu locations, with the location slug as key and its description as value. The array is passed as is to ``register_nav_menus``.

### Post types
Each post type is an array with the following keys. Post types without a string ``name`` are skipped.

| Key | Type | Default | Description |
| --- | --- | --- | --- |
| ``name`` | string | - | Required. The post type key. |
| ``singular`` | string | ``plural``, or a readable version of ``name`` | The singular name, used in the default labels. |
| ``plural`` | string | ``singular``, or a readable version of ``name`` | The plural name, used in the default labels. |
| ``args`` | array | ``[]`` | The arguments as supported by ``register_post_type``. |
| ``slug`` | string | - | Sets ``args['rewrite']['slug']``, keeping the other rewrite arguments. |
| ``icon`` | string | - | Sets ``args['menu_icon']``. |
| ``taxonomies`` | array | - | Existing taxonomies to connect to this post type. Taxonomies which do not exist at that moment are skipped. |

The arguments are merged with the defaults ``['public' => true, 'labels' => [...]]``. The default labels are generated from the singular and plural name.
A readable version of the name is the name with dashes and underscores replaced by spaces and every word capitalized, so ``my_beer`` becomes ``My Beer``.
The merge is not recursive: if you pass ``labels`` within ``args``, all default labels are replaced by your labels.

### Sidebars
Each sidebar is an array with the arguments supported by ``register_sidebar``, such as ``id``, ``name`` and ``description``. These are merged with the following defaults:

```php
[
    'before_widget' => '<section id="%1$s" class="widget %2$s">',
    'after_widget'  => '</section>',
    'before_title'  => '<h3 class="widget-title">',
    'after_title'   => '</h3>'
]
```

### Taxonomies
Each taxonomy is an array with the following keys. Taxonomies without a string ``name`` or without an ``object`` are skipped.

| Key | Type | Default | Description |
| --- | --- | --- | --- |
| ``name`` | string | - | Required. The taxonomy key. |
| ``object`` | string or array | - | Required. The post type or post types for this taxonomy, as supported by ``register_taxonomy``. |
| ``singular`` | string | ``plural``, or a readable version of ``name`` | The singular name, used in the default labels. |
| ``plural`` | string | ``singular``, or a readable version of ``name`` | The plural name, used in the default labels. |
| ``args`` | array | ``[]`` | The arguments as supported by ``register_taxonomy``. |
| ``slug`` | string | - | Sets ``args['rewrite']['slug']``, keeping the other rewrite arguments. |

The arguments are merged with the defaults ``['hierarchical' => true, 'labels' => [...]]``. As with post types, passing ``labels`` within ``args`` replaces all default labels.

### Widgets
An array of widgets, either as the (namespaced) name of a widget class or as an instance of a widget class. Class names of classes that do not exist are skipped.

## Backwards compatibility
The keys ``postTypes`` and ``imageSizes`` are deprecated, but still supported. Use ``post_types`` and ``image_sizes`` instead.
If both the camelCase and the snake_case key are given, only the camelCase key is registered.
