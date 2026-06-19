<x-landingBuilder-input
    label="Menu Title (e.g. Our Centers)"
    name="contents[organizations][{{ !empty($itemKey) ? $itemKey : 'record' }}][title]"
    value="{{ (!empty($orgData) and !empty($orgData['title'])) ? $orgData['title'] : '' }}"
    placeholder="Enter title..."
    hint="" 
    className=""
/>

<div class="form-group mt-15">
    <label class="form-group-label bg-white">Show Organization Type</label>
    <select name="contents[organizations][{{ !empty($itemKey) ? $itemKey : 'record' }}][type]" class="form-control bg-white">
        <option value="all">All Organizations</option>
        <option value="school" {{ (!empty($orgData) and $orgData['type'] == 'school') ? 'selected' : '' }}>Only Schools</option>
        <option value="college" {{ (!empty($orgData) and $orgData['type'] == 'college') ? 'selected' : '' }}>Only Colleges</option>
        <option value="institute" {{ (!empty($orgData) and $orgData['type'] == 'institute') ? 'selected' : '' }}>Only Institutes</option>
    </select>
</div>

<div class="d-flex align-items-center justify-content-end mt-24">
    <button type="button" class="js-addable-accordion-remove-btn btn btn-danger btn-lg">{{ trans('public.delete') }}</button>
</div>