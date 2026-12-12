package com.example.gymmanagement.models

/** Error bodies from the API carry a message: {message, errors?}. */
data class ApiMessage(val message: String? = null)

/** Paging info on list endpoints: ?page and ?per_page (default 50). */
data class PageMeta(
    val page: Int = 1,
    val per_page: Int = 50,
    val total: Int = 0,
    val last_page: Int = 1,
)

/** Any list answer: {message, data: [...], meta?}. */
data class ListResponse<T>(
    val message: String? = null,
    val data: List<T> = emptyList(),
    val meta: PageMeta? = null,
)

/** Any single-object answer: {message, data}. */
data class ItemResponse<T>(
    val message: String? = null,
    val data: T? = null,
)
