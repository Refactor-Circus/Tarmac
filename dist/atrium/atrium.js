import { defineAtriumModule as e } from "@refactor-circus/atrium";
var t = { tarmac: {
	title: "Documents",
	back: "Back",
	open: "Open",
	more: "More",
	refresh: "Refresh",
	none: "None",
	page: "Page {page}",
	status: {
		pending: "Pending",
		running: "Running",
		completed: "Completed",
		failed: "Failed"
	},
	documents: {
		empty: "No documents yet",
		empty_description: "Upload a PDF or an image to parse it and extract from it.",
		load_failed: "The documents could not be loaded.",
		upload: "Upload",
		file: "A PDF or an image",
		upload_failed: "The document could not be uploaded.",
		forbidden: "You may not upload documents.",
		bytes: "{bytes} bytes"
	},
	document: {
		title: "Document",
		not_found: "Document not found",
		not_found_description: "It may have been deleted, or it is not one of yours.",
		load_failed: "The document could not be loaded.",
		delete: "Delete",
		delete_failed: "The document could not be deleted.",
		parser: "Parser",
		parser_default: "The default parser",
		parse: "Parse",
		parse_failed: "The parse could not be started.",
		parses: "Parses",
		no_parses: "Not parsed yet",
		no_parses_description: "Parse it to read its text, tables and figures.",
		pages: "{count} pages"
	},
	parse: {
		title: "Parse",
		not_found: "Parse not found",
		not_found_description: "It may have been deleted with its document, or it is not one of yours.",
		load_failed: "The parse could not be loaded.",
		working: "The document is being read. This page refreshes itself.",
		failed: "The parse failed",
		blocks: "Blocks",
		map_note: "Boxes are fractions of the page; the page is drawn at letter proportions.",
		estimated: "Placed by the model",
		measured: "Measured",
		confidence: "{percent}% confidence",
		markdown: "Markdown"
	},
	extract: {
		title: "Extract fields",
		schema: "Schema (JSON Schema)",
		instructions: "Instructions",
		first_page: "First page",
		last_page: "Last page",
		submit: "Extract",
		failed: "The extraction could not be started.",
		bad_json: "The schema is not JSON.",
		extractions: "Extractions",
		none: "Nothing extracted yet",
		needs_review: "Needs review",
		suggest: "Suggest a schema",
		use: "Use this schema"
	},
	analyses: {
		title: "Analyses",
		outline: "Outline",
		split: "Split",
		split_types: "Document types, separated by commas",
		failed: "The analysis could not be started.",
		none: "No analyses yet",
		kind: {
			split: "Split",
			outline: "Outline",
			schema: "Proposed schema"
		}
	},
	extraction: {
		title: "Extraction",
		not_found: "Extraction not found",
		not_found_description: "It may have been deleted with its document, or it is not one of yours.",
		load_failed: "The extraction could not be loaded.",
		working: "The fields are being extracted. This page refreshes itself.",
		failed: "The extraction failed",
		fields: "Fields",
		result: "Result",
		no_fields: "The document gave none of the schema's fields.",
		no_value: "No value",
		cited: "Cited on page {page}",
		nothing_cited: "Cites nothing",
		to_parse: "Open the parse",
		reasons: {
			no_source: "Cites no block",
			unknown_block: "Cites a block the parse does not have",
			not_found_in_source: "Not found in the cited text",
			low_confidence: "Read with low confidence",
			missing_required: "Required, and the document gives none",
			type_mismatch: "Not of the field's type"
		}
	}
} }, n = [
	{
		path: "/tarmac/documents/:document",
		name: "tarmac-documents-document",
		component: () => import("./chunks/_document_-UZiNpUkW.js")
	},
	{
		path: "/tarmac/documents",
		name: "tarmac-documents",
		component: () => import("./chunks/documents-CxeLoC9C.js")
	},
	{
		path: "/tarmac/parses/:parse",
		name: "tarmac-parses-parse",
		component: () => import("./chunks/_parse_-QnrjTSqn.js")
	},
	{
		path: "/tarmac/extractions/:extraction",
		name: "tarmac-extractions-extraction",
		component: () => import("./chunks/_extraction_-B64kRkkg.js")
	}
], r = {
	"tarmac.documents": "tarmac-documents",
	"tarmac.document": "tarmac-documents-document",
	"tarmac.parse": "tarmac-parses-parse",
	"tarmac.extraction": "tarmac-extractions-extraction"
}, i = e({
	key: "tarmac",
	routes: n,
	screens: r,
	messages: { en: t }
});
export { i as default, r as screens };
