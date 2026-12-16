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
        'blocks'        => 'blocks',
        'image_sizes'   => 'image_sizes',
        'imageSizes'    => 'image_sizes',
        'menus'         => 'menus',
        'post_types'    => 'post_types',
        'postTypes'     => 'post_types',
        'sidebars'      => 'sidebars',
        'taxonomies'    => 'taxonomies',
        'widgets'       => 'widgets'
    ];
    
    /**
     * Set the initial state of the class
     *
     * @param array     $register   The array with objects to be registered, supports post_types, taxonomies, menus, sidebars, widgets, blocks and image_sizes
     * @param string    $textdomain The language domain for the current plugin or theme
     */
    public function __construct(array $register = [], string $textdomain = '') {
        $this->register     = $register;
        $this->textdomain   = $textdomain;

        // Maintains backwards compatibility with the older camelCase set-up, merging both set-ups
        foreach( ['postTypes' => 'post_types', 'imageSizes' => 'image_sizes'] as $old => $new ) {
            if( isset($this->register[$old]) && is_array($this->register[$old]) ) {
                $current                = isset($this->register[$new]) && is_array($this->register[$new]) ? $this->register[$new] : [];
                $this->register[$new]   = array_merge( $this->register[$old], $current );
            }
        }

        // Execute our register methods, but only once per type
        $executed = [];

        foreach( $register as $key => $values ) {

            if( ! is_array($values) || ! is_string($key) || ! isset($this->types[$key]) || in_array($this->types[$key], $executed, true) ) {
                continue;
            }

            $method     = $this->types[$key];
            $executed[] = $method;

            $this->$method();
            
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
        
        add_action( 'init', function() {
            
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
                        'add_new'               => __('Add New', $this->textdomain),
                        'add_new_item'          => sprintf( __('Add New %s', $this->textdomain), $singular ),
                        'edit_item'             => sprintf( __('Edit %s', $this->textdomain), $singular ),
                        'new_item'              => sprintf( __('New %s', $this->textdomain), $singular ),
                        'view_item'             => sprintf( __('View %s', $this->textdomain), $singular ),
                        'search_items'          => sprintf( __('Search %s', $this->textdomain), $plural ),
                        'not_found'             => sprintf( __('No %s found', $this->textdomain), $plural ),
                        'not_found_in_trash'    => sprintf( __('No %s found in Trash', $this->textdomain), $plural ),
                        'parent_item_colon'     => sprintf( __('Parent %s:', $this->textdomain), $singular ),                    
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
        
        add_action( 'init', function() {
            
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
                        'all_items'                     => sprintf( __('All %s', $this->textdomain), $plural ),
                        'edit_item'                     => sprintf( __('Edit %s', $this->textdomain), $singular ),
                        'view_item'                     => sprintf( __('View %s', $this->textdomain), $singular ),
                        'update_item'                   => sprintf( __('Update %s', $this->textdomain), $singular ),
                        'add_new_item'                  => sprintf( __('Add New %s', $this->textdomain), $singular ),
                        'new_item_name'                 => sprintf( __('New %s Name', $this->textdomain), $singular ),
                        'parent_item'                   => sprintf( __('Parent %s', $this->textdomain), $plural ),
                        'parent_item_colon'             => sprintf( __('Parent %s:', $this->textdomain), $plural ),
                        'search_items'                  => sprintf( __('Search %s', $this->textdomain), $plural ),
                        'popular_items'                 => sprintf( __('Popular %s', $this->textdomain), $plural ),
                        'separate_items_with_commas'    => sprintf( __('Separate %s with commas', $this->textdomain), $plural ),
                        'add_or_remove_items'           => sprintf( __('Add or remove %s', $this->textdomain), $plural ),
                        'choose_from_most_used'         => sprintf( __('Choose from most used %s', $this->textdomain), $plural ),
                        'not_found'                     => sprintf( __('No %s found', $this->textdomain), $plural )                   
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
        
        add_action( 'widgets_init', function() {
            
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
        
        add_action( 'after_setup_theme', function() {
            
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
        
        add_action( 'widgets_init', function() {
            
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
        
        add_action( 'after_setup_theme', function() {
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

        if( did_action('init') ) {
            $register();
        } else {
            add_action( 'init', $register );
        }
 
    }
    
}
