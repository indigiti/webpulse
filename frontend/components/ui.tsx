import {Slot} from '@radix-ui/react-slot';
import {cva} from 'class-variance-authority';
import {clsx} from 'clsx';
import {twMerge} from 'tailwind-merge';
import type {ButtonHTMLAttributes,HTMLAttributes} from 'react';
export const cn=(...v:Parameters<typeof clsx>)=>twMerge(clsx(v));
const variants=cva('button',{variants:{variant:{default:'primary',outline:'outline'}},defaultVariants:{variant:'default'}});
export function Button({asChild,variant,className,...props}:ButtonHTMLAttributes<HTMLButtonElement>&{asChild?:boolean;variant?:'default'|'outline'}){const C=asChild?Slot:'button';return <C className={cn(variants({variant}),className)} {...props}/>}
export function Card({className,...props}:HTMLAttributes<HTMLDivElement>){return <div className={cn('panel',className)} {...props}/>}
