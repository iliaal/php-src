/*
   +----------------------------------------------------------------------+
   | Copyright © The PHP Group and Contributors.                          |
   +----------------------------------------------------------------------+
   | This source file is subject to the Modified BSD License that is      |
   | bundled with this package in the file LICENSE, and is available      |
   | through the World Wide Web at <https://www.php.net/license/>.        |
   |                                                                      |
   | SPDX-License-Identifier: BSD-3-Clause                                |
   +----------------------------------------------------------------------+
   | Author: Arpad Ray <arpad@php.net>                                    |
   +----------------------------------------------------------------------+
 */

#include "php.h"
#include "php_session.h"
#include "mod_files.h"

#define PS_SANITY_CHECK \
	if (PS(session_status) != php_session_active) { \
		zend_throw_error(NULL, "Session is not active"); \
		RETURN_THROWS(); \
	} \
	if (PS(default_mod) == NULL) { \
		zend_throw_error(NULL, "Cannot call default session handler"); \
		RETURN_THROWS(); \
	}

#define PS_SANITY_CHECK_IS_OPEN \
	PS_SANITY_CHECK; \
	if (!PS(mod_user_is_open)) { \
		php_error_docref(NULL, E_WARNING, "Parent session handler is not open"); \
		RETURN_FALSE; \
	}

static const char *ps_files_save_path_directory(const char *save_path)
{
	const char *p = strchr(save_path, ';');
	if (p) {
		p++;
		const char *p2 = strchr(p, ';');
		if (p2) {
			p = p2 + 1;
		}
		return p;
	}
	return save_path;
}

static bool ps_files_same_directory(const char *a, const char *b)
{
	if (*a == '\0' || *b == '\0') {
		return false;
	}
	char *expanded_a = expand_filepath(a, NULL);
	char *expanded_b = expand_filepath(b, NULL);
	bool same = false;
	char *expanded[2] = {expanded_a, expanded_b};
	for (size_t i = 0; i < 2; i++) {
		if (expanded[i]) {
			size_t len = strlen(expanded[i]);
			while (len > 1 && IS_SLASH(expanded[i][len - 1]) && !(len == 3 && expanded[i][1] == ':')) {
				expanded[i][--len] = '\0';
			}
		}
	}
	if (expanded_a && expanded_b) {
#ifdef PHP_WIN32
		same = strcasecmp(expanded_a, expanded_b) == 0;
#else
		same = strcmp(expanded_a, expanded_b) == 0;
#endif
	} else {
		same = strcmp(a, b) == 0;
	}
	if (expanded_a) {
		efree(expanded_a);
	}
	if (expanded_b) {
		efree(expanded_b);
	}
	return same;
}

PHP_METHOD(SessionHandler, open)
{
	zend_string *save_path, *session_name;
	zend_result ret;

	if (zend_parse_parameters(ZEND_NUM_ARGS(), "PS", &save_path, &session_name) == FAILURE) {
		RETURN_THROWS();
	}

	PS_SANITY_CHECK;

	if (PG(open_basedir) && PS(default_mod) == ps_files_ptr && ZSTR_LEN(save_path) > 0) {
		const char *directory = ps_files_save_path_directory(ZSTR_VAL(save_path));
		const char *configured = ps_files_save_path_directory(ZSTR_VAL(PS(save_path)));
		if (!ps_files_same_directory(directory, configured) && php_check_open_basedir(directory)) {
			RETURN_FALSE;
		}
	}

	zend_try {
		ret = PS(default_mod)->s_open(&PS(mod_data), save_path, session_name);
	} zend_catch {
		PS(session_status) = php_session_none;
		zend_bailout();
	} zend_end_try();

	if (SUCCESS == ret) {
		ZEND_ASSERT(PS(mod_data) && "opened default session must have mod_data");
		PS(mod_user_is_open) = true;
	}

	RETURN_BOOL(SUCCESS == ret);
}

PHP_METHOD(SessionHandler, close)
{
	zend_result ret;

	// don't return on failure, since not closing the default handler
	// could result in memory leaks or other nasties
	zend_parse_parameters_none();

	PS_SANITY_CHECK_IS_OPEN;

	PS(mod_user_is_open) = false;

	zend_try {
		ret = PS(default_mod)->s_close(&PS(mod_data));
	} zend_catch {
		PS(session_status) = php_session_none;
		zend_bailout();
	} zend_end_try();

	RETURN_BOOL(SUCCESS == ret);
}

PHP_METHOD(SessionHandler, read)
{
	zend_string *val;
	zend_string *key;

	if (zend_parse_parameters(ZEND_NUM_ARGS(), "S", &key) == FAILURE) {
		RETURN_THROWS();
	}

	PS_SANITY_CHECK_IS_OPEN;

	if (PS(default_mod)->s_read(&PS(mod_data), key, &val, PS(gc_maxlifetime)) == FAILURE) {
		RETURN_FALSE;
	}

	RETURN_STR(val);
}

PHP_METHOD(SessionHandler, write)
{
	zend_string *key, *val;

	if (zend_parse_parameters(ZEND_NUM_ARGS(), "SS", &key, &val) == FAILURE) {
		RETURN_THROWS();
	}

	PS_SANITY_CHECK_IS_OPEN;

	RETURN_BOOL(SUCCESS == PS(default_mod)->s_write(&PS(mod_data), key, val, PS(gc_maxlifetime)));
}

PHP_METHOD(SessionHandler, destroy)
{
	zend_string *key;

	if (zend_parse_parameters(ZEND_NUM_ARGS(), "S", &key) == FAILURE) {
		RETURN_THROWS();
	}

	PS_SANITY_CHECK_IS_OPEN;

	RETURN_BOOL(SUCCESS == PS(default_mod)->s_destroy(&PS(mod_data), key));
}

PHP_METHOD(SessionHandler, gc)
{
	zend_long maxlifetime;
	zend_long nrdels = -1;

	if (zend_parse_parameters(ZEND_NUM_ARGS(), "l", &maxlifetime) == FAILURE) {
		RETURN_THROWS();
	}

	PS_SANITY_CHECK_IS_OPEN;

	if (PS(default_mod)->s_gc(&PS(mod_data), maxlifetime, &nrdels) == FAILURE) {
		RETURN_FALSE;
	}
	RETURN_LONG(nrdels);
}

PHP_METHOD(SessionHandler, create_sid)
{
	ZEND_PARSE_PARAMETERS_NONE();

	PS_SANITY_CHECK;
	if (!PS(mod_user_is_open)) {
		php_error_docref(NULL, E_WARNING, "Parent session handler is not open, defaulting to session_create_id()");
		RETURN_STR(php_session_create_id(NULL));
	}

	zend_string *id = PS(default_mod)->s_create_sid(&PS(mod_data));
	if (UNEXPECTED(id == NULL)) {
		zend_throw_error(NULL, "Failed to create session ID: %s (path: %s)", PS(mod)->s_name, ZSTR_VAL(PS(save_path)));
	}

	RETURN_STR(id);
}

PHP_METHOD(SessionHandler, validateId)
{
	zend_string *id;

	if (zend_parse_parameters(ZEND_NUM_ARGS(), "S", &id) == FAILURE) {
		RETURN_THROWS();
	}

	PS_SANITY_CHECK;
	if (!PS(mod_user_is_open)) {
		php_error_docref(NULL, E_WARNING, "Parent session handler is not open, ignoring ID validation");
		RETURN_TRUE;
	}

	zend_result status = PS(default_mod)->s_validate_sid(&PS(mod_data), id);

	RETURN_BOOL(status == SUCCESS);
}
