import React, { useState } from "react";
import {
    Box,
    TextField,
    Button,
    Chip,
    Typography,
    Select,
    MenuItem,
    InputLabel,
    FormControl,
    OutlinedInput,
    Checkbox,
    ListItemText
} from "@mui/material";
import IconButton from '@mui/material/IconButton';
import DeleteIcon from '@mui/icons-material/Delete';
import AddIcon from '@mui/icons-material/Add';
import { useDispatch } from "react-redux";
import { setCusDialogOpen } from "../../../../Store/Slice/databucketSlice";

const columnOptions = [
    "Ticket No", "Assigned To", "Status",
    "Contact Name", "Organization Name", "Reason"
];

const fieldOptions = [
    "Status", "Priority", "Type"
];

const operatorOptions = [
    "Equals", "Not Equals", "Contains", "Does Not Contain"
];

const conditionValueOptions = [
    "Open", "Pending CSR", "Closed", "Resolved", "In Progress"
];

const ITEM_HEIGHT = 48;
const ITEM_PADDING_TOP = 8;
const MenuProps = {
    PaperProps: {
        style: {
            maxHeight: ITEM_HEIGHT * 4.5 + ITEM_PADDING_TOP,
            width: 250,
        },
    },
};

export default function AddCustomFields() {
    const dispatch = useDispatch();
    const [conditionCounter, setConditionCounter] = useState(1);

    const [formData, setFormData] = useState({
        listName: "New Cases",
        selectedColumns: ["Ticket No", "Assigned To"],
        conditions: [
            {
                id: 1,
                field: "Status",
                operator: "Equals",
                values: ["Open", "Pending CSR"]
            }
        ]
    });

    const addCondition = () => {
        const nextId = conditionCounter + 1;
        setConditionCounter(nextId);
        setFormData(prev => ({
            ...prev,
            conditions: [
                ...prev.conditions,
                {
                    id: nextId,
                    field: "Status",
                    operator: "Equals",
                    values: []
                }
            ]
        }));
    };

    const updateConditionField = (index: number, field: string) => {
        const updated = [...formData.conditions];
        updated[index].field = field;
        setFormData(prev => ({ ...prev, conditions: updated }));
    };

    const updateConditionOperator = (index: number, operator: string) => {
        const updated = [...formData.conditions];
        updated[index].operator = operator;
        setFormData(prev => ({ ...prev, conditions: updated }));
    };

    const updateConditionValues = (index: number, values: string[]) => {
        const updated = [...formData.conditions];
        updated[index].values = values;
        setFormData(prev => ({ ...prev, conditions: updated }));
    };

    const removeCondition = (id: number) => {
        const updated = formData.conditions.filter(cond => cond.id !== id);
        setFormData(prev => ({ ...prev, conditions: updated }));
    };

    const handleSave = () => {
        dispatch(setCusDialogOpen(false));
    };

    const handleCancel = () => {
        dispatch(setCusDialogOpen(false));
    };

    return (
        <Box
            sx={{
                display: 'flex',
                flexDirection: 'column',
                gap: 4,
                maxWidth: '100%',
                p: 4,
                backgroundColor: '#fff',
            }}
        >
            <Box>
                <Typography variant="overline" sx={{ fontWeight: 800, color: '#3858e9', letterSpacing: '1px', mb: 1, display: 'block' }}>
                    View Configuration
                </Typography>
                <Typography variant="h5" sx={{ fontWeight: 800, color: '#1a1a1a', mb: 1 }}>Configure Custom Filter</Typography>
                <Typography variant="body2" sx={{ color: '#666' }}>Define how your log records should be filtered and which columns to display.</Typography>
            </Box>

            {/* List Name */}
            <Box>
                <Typography variant="body2" sx={{ fontWeight: 700, color: '#444', mb: 1, ml: 0.5 }}>
                    List Identifier Name
                </Typography>
                <TextField
                    fullWidth
                    required
                    placeholder="e.g. Priority Cases"
                    value={formData.listName}
                    onChange={(e) => setFormData(prev => ({ ...prev, listName: e.target.value }))}
                    sx={{
                        '& .MuiOutlinedInput-root': {
                            borderRadius: '12px',
                            backgroundColor: '#fcfcfc',
                            '& fieldset': { borderColor: '#e0e0e0' },
                            '&:hover fieldset': { borderColor: '#3858e9' },
                        },
                        '& .MuiInputBase-input': { border: 'none !important', boxShadow: 'none !important', outline: 'none !important' }
                    }}
                />
            </Box>

            {/* Column Selector */}
            <Box>
                <Typography variant="body2" sx={{ fontWeight: 700, color: '#444', mb: 1, ml: 0.5 }}>
                    Display Columns & Sequence
                </Typography>
                <FormControl fullWidth>
                    <Select
                        multiple
                        value={formData.selectedColumns}
                        onChange={(e) =>
                            setFormData(prev => ({
                                ...prev,
                                selectedColumns: typeof e.target.value === 'string'
                                    ? e.target.value.split(',')
                                    : e.target.value
                            }))
                        }
                        sx={{
                            borderRadius: '12px',
                            backgroundColor: '#fcfcfc',
                            '& .MuiOutlinedInput-notchedOutline': { borderColor: '#e0e0e0' },
                            '&:hover .MuiOutlinedInput-notchedOutline': { borderColor: '#3858e9' },
                            '& .MuiInputBase-input': { border: 'none !important', boxShadow: 'none !important', outline: 'none !important' }
                        }}
                        renderValue={(selected) => (
                            <Box sx={{ display: 'flex', flexWrap: 'wrap', gap: 1 }}>
                                {(selected as string[]).map((value) => (
                                    <Chip
                                        key={value}
                                        label={value}
                                        size="small"
                                        sx={{
                                            borderRadius: '8px',
                                            fontWeight: 700,
                                            backgroundColor: '#f0f6ff',
                                            color: '#3858e9',
                                            border: '1px solid #d0e3ff'
                                        }}
                                    />
                                ))}
                            </Box>
                        )}
                        MenuProps={MenuProps}
                    >
                        {columnOptions.map((name) => (
                            <MenuItem key={name} value={name} sx={{ py: 1 }}>
                                <Checkbox checked={formData.selectedColumns.indexOf(name) > -1} sx={{ color: '#3858e9', '&.Mui-checked': { color: '#3858e9' } }} />
                                <ListItemText primary={name} primaryTypographyProps={{ fontWeight: 600 }} />
                            </MenuItem>
                        ))}
                    </Select>
                </FormControl>
            </Box>

            {/* Conditions Section */}
            <Box>
                <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 2 }}>
                    <Typography variant="body2" sx={{ fontWeight: 800, color: '#444', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                        Active Filter Conditions
                    </Typography>
                    <Button
                        size="small"
                        onClick={addCondition}
                        sx={{ textTransform: 'none', fontWeight: 700, color: '#3858e9' }}
                        startIcon={<AddIcon />}
                    >
                        Add Logic
                    </Button>
                </Box>

                {formData.conditions.map((cond, index) => (
                    <Box
                        key={cond.id}
                        sx={{
                            display: 'grid',
                            gridTemplateColumns: '1fr 1fr 2fr 40px',
                            gap: 2,
                            mb: 2,
                            p: 2,
                            border: '1px solid #f0f0f0',
                            borderRadius: '12px',
                            backgroundColor: '#fbfbfb',
                            alignItems: 'center',
                            transition: 'all 0.2s ease',
                            '&:hover': { borderColor: '#d0e3ff', backgroundColor: '#fdfdff' }
                        }}
                    >
                        {/* Field */}
                        <FormControl size="small" fullWidth>
                            <Select
                                value={cond.field}
                                onChange={(e) => updateConditionField(index, e.target.value)}
                                sx={{
                                    borderRadius: '8px',
                                    backgroundColor: '#fff',
                                    '& .MuiInputBase-input': { border: 'none !important', boxShadow: 'none !important', outline: 'none !important' }
                                }}
                            >
                                {fieldOptions.map((opt) => (
                                    <MenuItem key={opt} value={opt} sx={{ fontWeight: 600 }}>{opt}</MenuItem>
                                ))}
                            </Select>
                        </FormControl>

                        {/* Operator */}
                        <FormControl size="small" fullWidth>
                            <Select
                                value={cond.operator}
                                onChange={(e) => updateConditionOperator(index, e.target.value)}
                                sx={{
                                    borderRadius: '8px',
                                    backgroundColor: '#fff',
                                    '& .MuiInputBase-input': { border: 'none !important', boxShadow: 'none !important', outline: 'none !important' }
                                }}
                            >
                                {operatorOptions.map((opt) => (
                                    <MenuItem key={opt} value={opt} sx={{ fontWeight: 600 }}>{opt}</MenuItem>
                                ))}
                            </Select>
                        </FormControl>

                        {/* Values */}
                        <FormControl size="small" fullWidth>
                            <Select
                                multiple
                                value={cond.values}
                                onChange={(e) =>
                                    updateConditionValues(index, typeof e.target.value === 'string' ? e.target.value.split(',') : e.target.value)
                                }
                                renderValue={(selected) => (
                                    <Box sx={{ display: 'flex', flexWrap: 'wrap', gap: 0.5 }}>
                                        {(selected as string[]).map((value) => (
                                            <Chip key={value} label={value} size="small" sx={{ height: '20px', fontSize: '10px', fontWeight: 800 }} />
                                        ))}
                                    </Box>
                                )}
                                MenuProps={MenuProps}
                                sx={{
                                    borderRadius: '8px',
                                    backgroundColor: '#fff',
                                    '& .MuiInputBase-input': { border: 'none !important', boxShadow: 'none !important', outline: 'none !important' }
                                }}
                            >
                                {conditionValueOptions.map((name) => (
                                    <MenuItem key={name} value={name}>
                                        <Checkbox size="small" checked={cond.values.indexOf(name) > -1} sx={{ color: '#3858e9', '&.Mui-checked': { color: '#3858e9' } }} />
                                        <ListItemText primary={name} primaryTypographyProps={{ fontSize: '13px', fontWeight: 600 }} />
                                    </MenuItem>
                                ))}
                            </Select>
                        </FormControl>

                        {/* Delete Button */}
                        <IconButton
                            size="small"
                            onClick={() => removeCondition(cond.id)}
                            sx={{ color: '#ff4d4f', '&:hover': { backgroundColor: '#fff1f0' } }}
                        >
                            <DeleteIcon fontSize="small" />
                        </IconButton>
                    </Box>
                ))}
            </Box>

            {/* Footer Action Buttons */}
            <Box sx={{ display: 'flex', justifyContent: 'flex-end', gap: 2, pt: 2, borderTop: '1px solid #f0f0f0' }}>
                <Button
                    variant="text"
                    onClick={handleCancel}
                    sx={{ textTransform: 'none', fontWeight: 700, color: '#999', px: 3 }}
                >
                    Discard Changes
                </Button>
                <Button
                    variant="contained"
                    onClick={handleSave}
                    sx={{
                        backgroundColor: '#3858e9',
                        '&:hover': { backgroundColor: '#2d46ba' },
                        color: 'white',
                        borderRadius: '12px',
                        textTransform: 'none',
                        fontWeight: 700,
                        px: 4,
                        py: 1,
                        boxShadow: '0 4px 12px rgba(56, 88, 233, 0.2)'
                    }}
                >
                    Apply Filter
                </Button>
            </Box>
        </Box>
    );
}
