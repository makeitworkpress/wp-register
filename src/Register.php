<?php
/**
 * Class wrapper for registering post types, taxonomies, sidebars, widget and menus.
 *
 * @author Make it WorkPress https://www.makeitworkpress.com
 */
namespace MakeitWorkPress\WP_Register;
use WP_Error as WP_Error;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Register {
    
    /**
     * Holds the array with types to register
     *
     * @var array
     * @access public
     */
    public $register;
    
    /**
     * Holds the string with the language domain.
     *
     * @var string
     * @access public
     */
    public $textdomain;

    /**
     * The supported registration types and the methods registering them.
     * The camelCase keys are deprecated, but still supported for backwards compatibility.
     *
     * @var array
     * @access private
     */
    private $types = [
        'taxonomies'    => 'taxonomies',
        'post_types'    => 'post_types',
        'postTypes'     => 'post_types',
        'blocks'        => 'blocks',
        'image_sizes'   => 'image_sizes',
        'imageSizes'    => 'image_sizes',
        'menus'         => 'menus',
        'sidebars'      => 'sidebars',
        'widgets'       => 'widgets'
    ];

    /**
     * The text domains for which a fallback to translations has been added already
     *
     * @var array
     * @access private
     */
    private static $translated_domains = [];
    
    /**
     * Set the initial state of the class
     *
     * @param array     $register   The array with objects to be registered, supports post_types, taxonomies, menus, sidebars, widgets, blocks and image_sizes
     * @param string    $textdomain The language domain for the current plugin or theme
     */
    public function __construct(array $register = [], string $textdomain = '') {
        $this->register     = $register;
        $this->textdomain   = $textdomain;

        $this->translations();

        /**
         * Execute our register methods, but only once per type. The methods are executed in a fixed order, regardless of the order
         * of the given array, so taxonomies are always registered before the post types that may connect to them.
         */
        $executed = [];

        foreach( $this->types as $key => $method ) {

            if( ! isset($register[$key]) || ! is_array($register[$key]) || in_array($method, $executed, true) ) {
                continue;
            }

            $executed[] = $method;
            $this->$method();

        }

    }

    /**
     * The labels of this library use the wp-register text domain, so translation tools can extract them.
     * If a custom text domain is given, translations from that domain are used as a fallback.
     */
    private function translations(): void {

        $textdomain = $this->textdomain;

        if( ! $textdomain || $textdomain === 'wp-register' || isset(self::$translated_domains[$textdomain]) ) {
            return;
        }

        self::$translated_domains[$textdomain] = true;

        add_filter( 'gettext_wp-register', function( $translation, $text ) use( $textdomain ) {

            if( $translation !== $text ) {
                return $translation;
            }

            return translate( $text, $textdomain );

        }, 10, 2 );

    }

    /**
     * Executes a registration on a hook, or directly if the hook has already been executed,
     * so types are also registered if this class is instantiated late.
     *
     * @param string    $hook       The hook
     * @param callable  $callback   The registration
     * @param int       $priority   The priority for the hook
     */
    private function on( string $hook, callable $callback, int $priority = 10 ): void {

        if( did_action($hook) ) {
            $callback();
        } else {
            add_action( $hook, $callback, $priority );
        }

    }

    /**
     * Register::postTypes is deprecated.
     * This code maintains backwards compatibility.
     */
    private function postTypes(): void {
        $this->post_types();
    }
    
    /**
     * Registers the post types
     */
    private function post_types(): void {
        
        $this->on( 'init', function() {

            // Backwards compatibility with the old setup
            $this->register['post_types'] = isset($this->register['postTypes']) ? $this->register['postTypes'] : $this->register['post_types']; 
            
            foreach( $this->register['post_types'] as $post_type ) {
                
                if( ! is_array($post_type) || ! isset($post_type['name']) || ! is_string($post_type['name']) ) {
                    continue;
                }

                list( $singular, $plural ) = $this->get_names( $post_type );
                
                $defaults = [
                    'labels' => [
                        'name'                  => $plural,
                        'singular_name'         => $singular,
                        'menu_name'             => $plural,
                        'all_items'             => $plural,
                        'add_new'               => __('Add New', 'wp-register'),
                        'add_new_item'          => sprintf( __('Add New %s', 'wp-register'), $singular ),
                        'edit_item'             => sprintf( __('Edit %s', 'wp-register'), $singular ),
                        'new_item'              => sprintf( __('New %s', 'wp-register'), $singular ),
                        'view_item'             => sprintf( __('View %s', 'wp-register'), $singular ),
                        'search_items'          => sprintf( __('Search %s', 'wp-register'), $plural ),
                        'not_found'             => sprintf( __('No %s found', 'wp-register'), $plural ),
                        'not_found_in_trash'    => sprintf( __('No %s found in Trash', 'wp-register'), $plural ),
                        'parent_item_colon'     => sprintf( __('Parent %s:', 'wp-register'), $singular ),                    
                    ],
                    'public' => true,
                ];

                $post_type['args'] = isset($post_type['args']) && is_array($post_type['args']) ? $post_type['args'] : [];
                
                // Fastforwards icon setting
                if( isset($post_type['icon']) && $post_type['icon'] ) {
                    $post_type['args']['menu_icon'] = $post_type['icon'];
                } 
                
                // Fastforwards slug setting
                if( isset($post_type['slug']) && $post_type['slug'] ) {
                    $post_type['args']['rewrite']           = isset($post_type['args']['rewrite']) && is_array($post_type['args']['rewrite']) ? $post_type['args']['rewrite'] : [];
                    $post_type['args']['rewrite']['slug']   = $post_type['slug'];
                }                  
                
                // Merge defaults and arguments
                $post_type['args'] = wp_parse_args( $post_type['args'], $defaults );
                
                register_post_type($post_type['name'], $post_type['args']);

                // Adds existing taxonomies to this post type
                if( isset($post_type['taxonomies']) && is_array($post_type['taxonomies']) ) {
                    foreach( $post_type['taxonomies'] as $taxonomy ) {
                        if( ! is_string($taxonomy) || ! taxonomy_exists($taxonomy) ) {
                            continue;
                        }
                        register_taxonomy_for_object_type($taxonomy, $post_type['name']);
                    }
                }
                
            }
            
        } );
        
    }
    
    /**
     * Register custom taxonomies
     */
    private function taxonomies(): void {
        
        $this->on( 'init', function() {
            
            foreach( $this->register['taxonomies'] as $taxonomy ) {
                
                // We should have a name and object
                if( ! is_array($taxonomy) || ! isset($taxonomy['name']) || ! is_string($taxonomy['name']) || ! isset($taxonomy['object']) ) {
                    continue;
                } 

                list( $singular, $plural ) = $this->get_names( $taxonomy );
                
                $defaults = [
                    'labels' => [
                        'name'                          => $plural,
                        'singular_name'                 => $singular,
                        'menu_name'                     => $plural,
                        'all_items'                     => sprintf( __('All %s', 'wp-register'), $plural ),
                        'edit_item'                     => sprintf( __('Edit %s', 'wp-register'), $singular ),
                        'view_item'                     => sprintf( __('View %s', 'wp-register'), $singular ),
                        'update_item'                   => sprintf( __('Update %s', 'wp-register'), $singular ),
                        'add_new_item'                  => sprintf( __('Add New %s', 'wp-register'), $singular ),
                        'new_item_name'                 => sprintf( __('New %s Name', 'wp-register'), $singular ),
                        'parent_item'                   => sprintf( __('Parent %s', 'wp-register'), $singular ),
                        'parent_item_colon'             => sprintf( __('Parent %s:', 'wp-register'), $singular ),
                        'search_items'                  => sprintf( __('Search %s', 'wp-register'), $plural ),
                        'popular_items'                 => sprintf( __('Popular %s', 'wp-register'), $plural ),
                        'separate_items_with_commas'    => sprintf( __('Separate %s with commas', 'wp-register'), $plural ),
                        'add_or_remove_items'           => sprintf( __('Add or remove %s', 'wp-register'), $plural ),
                        'choose_from_most_used'         => sprintf( __('Choose from most used %s', 'wp-register'), $plural ),
                        'not_found'                     => sprintf( __('No %s found', 'wp-register'), $plural )                   
                    ],
                    'hierarchical' => true
                ];

                $taxonomy['args'] = isset($taxonomy['args']) && is_array($taxonomy['args']) ? $taxonomy['args'] : [];
                
                // Set the slug, keeping other rewrite arguments
                if( isset($taxonomy['slug']) && $taxonomy['slug'] ) {
                    $taxonomy['args']['rewrite']            = isset($taxonomy['args']['rewrite']) && is_array($taxonomy['args']['rewrite']) ? $taxonomy['args']['rewrite'] : [];
                    $taxonomy['args']['rewrite']['slug']    = $taxonomy['slug'];
                } 
                    
                // Merge defaults and arguments
                $taxonomy['args'] = wp_parse_args( $taxonomy['args'], $defaults );                    
                
                register_taxonomy( $taxonomy['name'], $taxonomy['object'], $taxonomy['args'] );
                
            }
            
        } );
        
    }

    /**
     * Retrieves the singular and plural name for a post type or taxonomy, falling back to a readable version of the name
     *
     * @param   array $object The post type or taxonomy configuration
     * @return  array The singular and plural name
     */
    private function get_names( array $object ): array {

        $fallback   = ucwords( str_replace(['-', '_'], ' ', $object['name']) );
        $singular   = isset($object['singular']) && is_string($object['singular']) && $object['singular'] ? $object['singular'] : '';
        $plural     = isset($object['plural']) && is_string($object['plural']) && $object['plural'] ? $object['plural'] : '';

        return [
            $singular ? $singular : ($plural ? $plural : $fallback), 
            $plural ? $plural : ($singular ? $singular : $fallback)
        ];

    }
    
    /**
     * Register sidebars
     */
    private function sidebars(): void {
        
        $this->on( 'widgets_init', function() {
            
            foreach( $this->register['sidebars'] as $sidebar ) {

                if( ! is_array($sidebar) ) {
                    continue;
                }

                // Default attributes for the sidebars
                $defaults = [
                    'before_widget' => '<section id="%1$s" class="widget %2$s">',
                    'after_widget'  => '</section>',
                    'before_title'  => '<h3 class="widget-title">',
                    'after_title'   => '</h3>'
                ];

                $sidebar = wp_parse_args( $sidebar, $defaults );

                register_sidebar( $sidebar );

            }
            
        } );
            
    }

    /**
     * Register::imageSizes is deprecated.
     * This code maintains backwards compatibility.
     */
    private function imageSizes(): void {
        $this->image_sizes();
    }    
    
    /**
     * Registers custom image sizes
     * If themes hook early on after_setup_theme, this function can still be executed
     */
    private function image_sizes(): void {
        
        $this->on( 'after_setup_theme', function() {

            // Maintains backwards compatibility with older camelCase set-up
            $this->register['image_sizes'] = isset($this->register['imageSizes']) ? $this->register['imageSizes'] : $this->register['image_sizes'];
            
            foreach( $this->register['image_sizes'] as $image_size ) {

                if( ! is_array($image_size) || ! isset($image_size['name']) || ! is_string($image_size['name']) ) {
                    continue;
                }

                add_image_size( 
                    $image_size['name'], 
                    isset($image_size['width']) ? (int) $image_size['width'] : 0, 
                    isset($image_size['height']) ? (int) $image_size['height'] : 0, 
                    isset($image_size['crop']) ? $image_size['crop'] : false 
                );
            }
            
        }, 20 );
        
    }
    
    /**
     * Registers custom widgets, either by class name or as a widget instance
     */
    private function widgets(): void {
        
        $this->on( 'widgets_init', function() {
            
            foreach( $this->register['widgets'] as $widget ) {
                
                if( ! is_object($widget) && ! (is_string($widget) && class_exists($widget)) ) {
                    continue;
                }
                
                register_widget( $widget );
            }
            
        } );
    }
    
    /**
     * Register menus
     */
    private function menus(): void {
        
        $this->on( 'after_setup_theme', function() {
            register_nav_menus( $this->register['menus'] );
        }, 20 );
        
    }

    /**
     * Register gutenberg blocks
     * Blocks are registered on init, as recommended by WordPress, or directly if init has already been executed.
     */
    private function blocks(): void {

        $register = function() {

            foreach( $this->register['blocks'] as $block ) {

                // Type should be set, being a block name, path to a block.json file or a WP_Block_Type object
                if( ! is_array($block) || ! isset($block['type']) || ! $block['type'] ) {
                    continue;
                }

                // Arguments are optional, for example when registering a block from a block.json file
                if( isset($block['args']) && ! is_array($block['args']) ) {
                    continue;
                }            

                register_block_type( $block['type'], isset($block['args']) ? $block['args'] : [] );

            }

        };

        $this->on( 'init', $register );
 
    }
    
}
