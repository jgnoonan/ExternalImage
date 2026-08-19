<?php
if ( !defined( 'MEDIAWIKI' ) ) {
    exit;
}

class ExternalImage {
    public static function onParserFirstCallInit( Parser $parser ) {
        $parser->setHook( 'img', [ __CLASS__, 'renderExtImg' ] );
    }

    public static function onParserBeforeInternalParse( Parser $parser, &$text, $stripState ) {
        // Fix unclosed <img> tags by adding trailing slash
        // This regex matches <img> tags that are not self-closing and not properly closed
        $text = preg_replace_callback(
            '/<img\s+([^>]*?)\s*>(?!\s*<\/img>)/i',
            function( $matches ) {
                // Ensure there's no trailing slash already and no closing tag
                $attributes = trim( $matches[1] );
                if ( !preg_match( '/\/\s*$/', $attributes ) ) {
                    return '<img ' . $attributes . ' />';
                }
                return $matches[0]; // Return original if already has slash
            },
            $text
        );
    }

    public static function renderExtImg( $input, array $args, Parser $parser, PPFrame $frame ) {
        // Allow fallback if src is embedded inside content (e.g., <img>https://url</img>)
        $input = trim( $input );
        if ( empty( $args['src'] ) && filter_var( $input, FILTER_VALIDATE_URL ) ) {
            $args['src'] = $input;
        }

        if ( empty( $args['src'] ) ) {
            return '<span style="color:red;">' . wfMessage( 'externalimage-error-src' )->escaped() . '</span>';
        }

        $src     = htmlspecialchars( $args['src'] );
        $width   = isset( $args['width'] ) ? htmlspecialchars( $args['width'] ) : '';
        $height  = isset( $args['height'] ) ? htmlspecialchars( $args['height'] ) : '';
        $alt     = isset( $args['alt'] ) ? htmlspecialchars( $args['alt'] ) : '';
        $link    = isset( $args['href'] ) ? htmlspecialchars( $args['href'] ) : '';
        $newtab  = isset( $args['newtab'] ) && strtolower( $args['newtab'] ) === 'true';
        $caption = isset( $args['caption'] ) ? htmlspecialchars( $args['caption'] ) : '';
        $align   = isset( $args['align'] ) ? strtolower( htmlspecialchars( $args['align'] ) ) : '';
        if ( !in_array( $align, [ 'left', 'right', 'center', 'none' ], true ) ) {
            $align = '';
        }

        $style = '';
        $imgSize = null;

        // Handle % dimensions
        if (( $width && strpos( $width, '%' ) !== false ) || ( $height && strpos( $height, '%' ) !== false )) {
            $imgSize = @getimagesize( $src );
        }

        if ( $width ) {
            if ( strpos( $width, '%' ) !== false && $imgSize ) {
                $computedWidth = $imgSize[0] * ( floatval( $width ) / 100 );
                $style .= "width:{$computedWidth}px;";
            } else {
                $style .= "width:{$width};";
            }
        }

        if ( $height ) {
            if ( strpos( $height, '%' ) !== false && $imgSize ) {
                $computedHeight = $imgSize[1] * ( floatval( $height ) / 100 );
                $style .= "height:{$computedHeight}px;";
            } else {
                $style .= "height:{$height};";
            }
        }

        // SVG pointer handling
        if ( preg_match( '/\.svg$/i', $src ) ) {
            $style .= "pointer-events:auto;";
        }

        $widthAttr = '';
        $heightAttr = '';

        if ( preg_match( '/\.svg$/i', $src ) ) {
            if ( $width && strpos( $width, '%' ) === false ) {
                $widthAttr = " width=\"{$width}\"";
            }
            if ( $height && strpos( $height, '%' ) === false ) {
                $heightAttr = " height=\"{$height}\"";
            }
        }

        $styleAttr = $style ? " style=\"{$style}\"" : '';
        $imgTag = "<img src=\"{$src}\" alt=\"{$alt}\"{$styleAttr}{$widthAttr}{$heightAttr} />";

        if ( $link ) {
            $target = $newtab ? " target=\"_blank\" rel=\"noopener noreferrer\"" : "";
            $imgTag = "<a href=\"{$link}\"{$target}>{$imgTag}</a>";
        }

        // Caption: wrap in an inline-block figure so the caption hugs the
        // image's actual rendered width (works for fixed and % widths alike).
        if ( $caption !== '' ) {
            $imgTag = "<div style=\"display:inline-block;text-align:center;\">{$imgTag}"
                . "<div style=\"font-size:90%;color:#54595d;margin-top:0.3em;\">{$caption}</div></div>";
        }

        // Alignment: wraps whatever we have so far (plain image, linked
        // image, or captioned figure).
        if ( $align === 'left' ) {
            $imgTag = "<div style=\"float:left;margin:0 1em 1em 0;\">{$imgTag}</div>";
        } elseif ( $align === 'right' ) {
            $imgTag = "<div style=\"float:right;margin:0 0 1em 1em;\">{$imgTag}</div>";
        } elseif ( $align === 'center' ) {
            $imgTag = "<div style=\"text-align:center;margin-bottom:1em;\">{$imgTag}</div>";
        }
        // 'none' or unset: no wrapper, unchanged existing behavior.

        return $imgTag;
    }
}

