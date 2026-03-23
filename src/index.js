/**
 * AI Content Toolkit — Gutenberg Sidebar
 *
 * Registers a plugin sidebar in the Block Editor with three AI-powered panels:
 * 1. Meta Description Generator
 * 2. Tag Suggester
 * 3. Post Summarizer
 *
 * @package AI_Content_Toolkit
 */

import { registerPlugin } from '@wordpress/plugins';
import { PluginSidebar, PluginSidebarMoreMenuItem } from '@wordpress/edit-post';
import {
    PanelBody,
    Button,
    TextareaControl,
    Spinner,
    Notice,
} from '@wordpress/components';
import { useSelect, useDispatch } from '@wordpress/data';
import { useState, useCallback } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import './style.css';

/* ------------------------------------------------------------------
 * Sidebar Icon (SVG)
 * ----------------------------------------------------------------*/

const AICTIcon = () => (
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M12 2L2 7l10 5 10-5-10-5z" stroke="currentColor" strokeWidth="2" strokeLinejoin="round" />
        <path d="M2 17l10 5 10-5"            stroke="currentColor" strokeWidth="2" strokeLinejoin="round" />
        <path d="M2 12l10 5 10-5"            stroke="currentColor" strokeWidth="2" strokeLinejoin="round" />
    </svg>
);

/* ------------------------------------------------------------------
 * Helpers
 * ----------------------------------------------------------------*/

/**
 * Strip HTML tags and return plain text.
 */
const stripHtml = ( html ) => {
    const el = document.createElement( 'div' );
    el.innerHTML = html;
    return el.textContent || el.innerText || '';
};

/**
 * Make an AJAX request to the PHP backend.
 *
 * @param {string} action  WordPress AJAX action name.
 * @param {string} content Post body text.
 * @param {string} title   Post title.
 * @returns {Object} Parsed response data.
 */
const apiRequest = async ( action, content, title ) => {
    const form = new FormData();
    form.append( 'action', action );
    form.append( 'nonce', window.aictData.nonce );
    form.append( 'content', content );
    form.append( 'title', title );

    const res  = await fetch( window.aictData.ajaxUrl, { method: 'POST', body: form } );
    const json = await res.json();

    if ( ! json.success ) {
        throw new Error( json.data?.message || 'Something went wrong.' );
    }
    return json.data;
};

/* ------------------------------------------------------------------
 * Panel 1 — Meta Description Generator
 * ----------------------------------------------------------------*/

const MetaDescriptionPanel = ( { content, title } ) => {
    const [ result, setResult ]   = useState( '' );
    const [ loading, setLoading ] = useState( false );
    const [ error, setError ]     = useState( '' );
    const [ copied, setCopied ]   = useState( false );

    const handleGenerate = useCallback( async () => {
        if ( ! content ) { setError( 'Write some content in your post first.' ); return; }
        setLoading( true ); setError( '' ); setCopied( false );
        try {
            const data = await apiRequest( 'aict_generate_meta', content, title );
            setResult( data.result );
        } catch ( err ) { setError( err.message ); }
        finally { setLoading( false ); }
    }, [ content, title ] );

    const handleCopy = useCallback( () => {
        navigator.clipboard.writeText( result );
        setCopied( true );
        setTimeout( () => setCopied( false ), 2000 );
    }, [ result ] );

    return (
        <PanelBody title={ __( '📝 Meta Description', 'ai-content-toolkit' ) } initialOpen={ true }>
            <p className="aict-hint">
                { __( 'Generate an SEO-optimized meta description from your post content.', 'ai-content-toolkit' ) }
            </p>

            <Button variant="primary" onClick={ handleGenerate } disabled={ loading } className="aict-btn">
                { loading
                    ? <><Spinner /> { __( 'Generating…', 'ai-content-toolkit' ) }</>
                    : __( 'Generate Meta Description', 'ai-content-toolkit' ) }
            </Button>

            { error && <Notice status="error" isDismissible={ false } className="aict-notice">{ error }</Notice> }

            { result && (
                <div className="aict-result">
                    <TextareaControl value={ result } onChange={ setResult } rows={ 3 } />
                    <div className="aict-result-footer">
                        <span className={ `aict-chars ${ result.length > 160 ? 'aict-over' : '' }` }>
                            { result.length } / 160
                        </span>
                        <Button variant="secondary" onClick={ handleCopy } className="aict-copy">
                            { copied ? __( '✓ Copied!', 'ai-content-toolkit' ) : __( 'Copy', 'ai-content-toolkit' ) }
                        </Button>
                    </div>
                </div>
            ) }
        </PanelBody>
    );
};

/* ------------------------------------------------------------------
 * Panel 2 — Tag Suggester
 * ----------------------------------------------------------------*/

const TagSuggesterPanel = ( { content, title } ) => {
    const [ tags, setTags ]       = useState( [] );
    const [ loading, setLoading ] = useState( false );
    const [ error, setError ]     = useState( '' );
    const [ copied, setCopied ]   = useState( false );

    const handleSuggest = useCallback( async () => {
        if ( ! content ) { setError( 'Write some content first.' ); return; }
        setLoading( true ); setError( '' );
        try {
            const data = await apiRequest( 'aict_suggest_tags', content, title );
            setTags( data.tags || [] );
        } catch ( err ) { setError( err.message ); }
        finally { setLoading( false ); }
    }, [ content, title ] );

    const handleCopy = useCallback( () => {
        navigator.clipboard.writeText( tags.join( ', ' ) );
        setCopied( true );
        setTimeout( () => setCopied( false ), 2000 );
    }, [ tags ] );

    return (
        <PanelBody title={ __( '🏷️ Tag Suggestions', 'ai-content-toolkit' ) } initialOpen={ false }>
            <p className="aict-hint">
                { __( 'Get AI-suggested tags based on your content.', 'ai-content-toolkit' ) }
            </p>

            <Button variant="primary" onClick={ handleSuggest } disabled={ loading } className="aict-btn">
                { loading
                    ? <><Spinner /> { __( 'Analyzing…', 'ai-content-toolkit' ) }</>
                    : __( 'Suggest Tags', 'ai-content-toolkit' ) }
            </Button>

            { error && <Notice status="error" isDismissible={ false } className="aict-notice">{ error }</Notice> }

            { tags.length > 0 && (
                <div className="aict-result">
                    <div className="aict-tags">
                        { tags.map( ( tag, i ) => (
                            <span key={ i } className="aict-tag">{ tag }</span>
                        ) ) }
                    </div>
                    <Button variant="secondary" onClick={ handleCopy } className="aict-copy">
                        { copied ? __( '✓ Copied!', 'ai-content-toolkit' ) : __( 'Copy All', 'ai-content-toolkit' ) }
                    </Button>
                </div>
            ) }
        </PanelBody>
    );
};

/* ------------------------------------------------------------------
 * Panel 3 — Post Summarizer
 * ----------------------------------------------------------------*/

const PostSummarizerPanel = ( { content, title } ) => {
    const [ summary, setSummary ] = useState( '' );
    const [ loading, setLoading ] = useState( false );
    const [ error, setError ]     = useState( '' );
    const [ applied, setApplied ] = useState( false );

    const { editPost } = useDispatch( 'core/editor' );

    const handleSummarize = useCallback( async () => {
        if ( ! content ) { setError( 'Write some content first.' ); return; }
        setLoading( true ); setError( '' ); setApplied( false );
        try {
            const data = await apiRequest( 'aict_summarize_post', content, title );
            setSummary( data.result );
        } catch ( err ) { setError( err.message ); }
        finally { setLoading( false ); }
    }, [ content, title ] );

    const handleApplyExcerpt = useCallback( () => {
        editPost( { excerpt: summary } );
        setApplied( true );
        setTimeout( () => setApplied( false ), 2000 );
    }, [ summary, editPost ] );

    const handleCopy = useCallback( () => {
        navigator.clipboard.writeText( summary );
    }, [ summary ] );

    return (
        <PanelBody title={ __( '📄 Post Summary', 'ai-content-toolkit' ) } initialOpen={ false }>
            <p className="aict-hint">
                { __( 'Generate a concise summary you can use as a post excerpt.', 'ai-content-toolkit' ) }
            </p>

            <Button variant="primary" onClick={ handleSummarize } disabled={ loading } className="aict-btn">
                { loading
                    ? <><Spinner /> { __( 'Summarizing…', 'ai-content-toolkit' ) }</>
                    : __( 'Summarize Post', 'ai-content-toolkit' ) }
            </Button>

            { error && <Notice status="error" isDismissible={ false } className="aict-notice">{ error }</Notice> }

            { summary && (
                <div className="aict-result">
                    <TextareaControl value={ summary } onChange={ setSummary } rows={ 4 } />
                    <div className="aict-btn-group">
                        <Button variant="secondary" onClick={ handleApplyExcerpt } className="aict-apply">
                            { applied ? __( '✓ Applied!', 'ai-content-toolkit' ) : __( 'Set as Excerpt', 'ai-content-toolkit' ) }
                        </Button>
                        <Button variant="tertiary" onClick={ handleCopy }>
                            { __( 'Copy', 'ai-content-toolkit' ) }
                        </Button>
                    </div>
                </div>
            ) }
        </PanelBody>
    );
};

/* ------------------------------------------------------------------
 * Main Sidebar Component
 * ----------------------------------------------------------------*/

const AICTSidebar = () => {
    // Extract plain text from all blocks in the editor.
    const { content, title } = useSelect( ( select ) => {
        const editor = select( 'core/editor' );
        const blocks = select( 'core/block-editor' ).getBlocks();

        const text = blocks
            .map( ( b ) => ( b.attributes?.content ? stripHtml( b.attributes.content ) : '' ) )
            .filter( Boolean )
            .join( '\n\n' );

        return {
            content: text || stripHtml( editor.getEditedPostContent() ),
            title:   editor.getEditedPostAttribute( 'title' ) || '',
        };
    }, [] );

    return (
        <>
            <PluginSidebarMoreMenuItem target="aict-sidebar">
                { __( 'AI Content Toolkit', 'ai-content-toolkit' ) }
            </PluginSidebarMoreMenuItem>

            <PluginSidebar
                name="aict-sidebar"
                title={ __( 'AI Content Toolkit', 'ai-content-toolkit' ) }
                icon={ <AICTIcon /> }
            >
                <div className="aict-sidebar">
                    <div className="aict-header">
                        <p>{ __( 'AI-powered tools to enhance your content workflow.', 'ai-content-toolkit' ) }</p>
                    </div>

                    <MetaDescriptionPanel content={ content } title={ title } />
                    <TagSuggesterPanel    content={ content } title={ title } />
                    <PostSummarizerPanel  content={ content } title={ title } />
                </div>
            </PluginSidebar>
        </>
    );
};

/* ------------------------------------------------------------------
 * Register the Plugin
 * ----------------------------------------------------------------*/

registerPlugin( 'ai-content-toolkit', {
    render: AICTSidebar,
} );